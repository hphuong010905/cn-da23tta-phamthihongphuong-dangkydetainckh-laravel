<?php

namespace App\Services\Projects;

use App\Enums\InAppNotificationType as Notice;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectContract;
use App\Models\ProjectExtensionDecision as Decision;
use App\Models\ProjectExtensionRequest as Application;
use App\Models\ProjectLifecycleEvent as Event;
use App\Models\User;
use App\Notifications\InAppEventNotification;
use App\Services\Notifications\InAppNotificationPublisher;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProjectExtensions
{
    public const REFERENCE = 'Mốc tham chiếu theo Điều 29, Quyết định 5692/QĐ-ĐHTV năm 2023: một lần, tối đa sáu tháng. Cần đối chiếu văn bản hiện hành và phạm vi áp dụng.';

    public function __construct(
        private ProjectProgress $progress,
        private ExecutionDocuments $documents,
        private InAppNotificationPublisher $notifications,
    ) {}

    public function contract(Project $project): ?ProjectContract
    {
        return $this->documents->currentContract($project, $this->documents->assignment($project));
    }

    public function hasPriorGrant(Project $project, ?int $exceptRequest = null): bool
    {
        return $project->lifecycleEvents()->where('event_type', Event::EXTENSION_APPROVED)
            ->whereHas('extensionDecision', fn ($query) => $query->when($exceptRequest,
                fn ($decisions) => $decisions->where('project_extension_request_id', '<>', $exceptRequest)))->exists();
    }

    public function submit(User $actor, Project $project, array $data): void
    {
        $this->withFile($data['file'], function (array $file) use ($actor, $project, $data) {
            $locked = $this->lock($project, $actor, 'submitProgress');
            $previous = $locked->extensionRequests()->with('latestDecision')->orderByDesc('request_number')->first();
            if ((int) $previous?->id !== (int) $data['previous_request_id'] || ($previous && ! $previous->latestDecision?->published_at)) {
                $this->reject('Đề tài đã có đơn đang chờ hoặc hồ sơ đã thay đổi. Vui lòng tải lại trang.');
            }
            $contract = $this->contract($locked);
            $due = $locked->current_due_on->toDateString();
            if (! $contract || $contract->id !== (int) $data['contract_id'] || $due !== $data['previous_due_on']) {
                $this->reject('Hợp đồng hoặc hạn hiện hành đã thay đổi. Vui lòng tải lại trang.');
            }
            if ($data['requested_due_on'] <= $due) {
                $this->reject('Hạn đề nghị phải sau hạn hiện hành.');
            }
            $item = $locked->extensionRequests()->create(Arr::only($data, [
                'requested_due_on', 'completed_work', 'remaining_work', 'reason',
            ]) + $file + [
                'contract_id' => $contract->id, 'previous_due_on' => $due,
                'request_number' => (int) $previous?->request_number + 1,
                'submitted_by_user_id' => $actor->id, 'submitted_at' => now(),
            ]);
            $this->supervisor($locked, Notice::ExtensionSubmitted, $item->id);
        });
    }

    public function review(User $actor, Project $project, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $project, $id, $data) {
            $locked = $this->lock($project, $actor, 'superviseProgress');
            $item = $locked->extensionRequests()->findOrFail($id);
            $this->requireLatest($locked, $item);
            if ($item->supervisor_reviewed_at || $item->decisions()->exists()) {
                $this->reject('Đơn này đã được xem xét.');
            }
            $item->update([
                'supervisor_reviewed_at' => now(), 'supervisor_reviewed_by_user_id' => $actor->id,
                'supervisor_review_outcome' => $data['outcome'], 'supervisor_feedback' => $data['feedback'] ?? null,
            ]);
            $this->notifications->toVerifiedStaff(Notice::ExtensionReviewed, $locked, $item->id);
            $this->notifications->toPrincipal(Notice::ExtensionReviewed, $locked, $item->id);
        });
    }

    public function record(User $actor, Project $project, int $id, array $data): void
    {
        $this->withFile($data['file'] ?? null, function (array $file) use ($actor, $project, $id, $data) {
            $locked = $this->lock($project, $actor, 'manageExecutionDocuments');
            $item = $locked->extensionRequests()->with('contract')->findOrFail($id);
            $latest = $item->decisions()->orderByDesc('version_number')->first();
            if ((int) $latest?->version_number !== (int) $data['expected_version']) {
                $this->reject('Phiên bản quyết định đã thay đổi.');
            }
            if ($data['decided_on'] < $item->submitted_at->toDateString()
                || ($latest && $data['decided_on'] < $latest->decided_on->toDateString())) {
                $this->reject('Ngày quyết định phải phù hợp thứ tự nộp đơn và các phiên bản đã ghi nhận.');
            }
            if ($latest && blank($data['student_feedback'] ?? null)) {
                $this->reject('Vui lòng ghi rõ nội dung và lý do hiệu chỉnh trong phản hồi.');
            }
            $this->checkDecision($locked, $item, $data['outcome'], $data['approved_due_on'] ?? null, $data['exception_reason'] ?? null);
            $item->decisions()->create(Arr::only($data, [
                'outcome', 'approved_due_on', 'decided_on', 'source_reference', 'student_feedback', 'exception_reason',
            ]) + $file + [
                'version_number' => (int) $latest?->version_number + 1,
                'recorded_by_user_id' => $actor->id, 'recorded_at' => now(),
            ]);
        });
    }

    public function publish(User $actor, Project $project, int $requestId, int $id, bool $confirmChange): void
    {
        DB::transaction(function () use ($actor, $project, $requestId, $id, $confirmChange) {
            $locked = $this->lock($project, $actor, 'manageExecutionDocuments');
            $item = $locked->extensionRequests()->with('contract')->findOrFail($requestId);
            $decision = $item->decisions()->findOrFail($id);
            if ($decision->published_at || $item->decisions()->orderByDesc('version_number')->value('id') !== $decision->id) {
                $this->reject('Quyết định đã công bố hoặc đã có phiên bản mới hơn.');
            }
            $due = $decision->approved_due_on?->toDateString();
            $applied = $this->checkDecision($locked, $item, $decision->outcome, $due, $decision->exception_reason);
            $previousDue = $locked->current_due_on->toDateString();
            if ($applied && $due !== $previousDue && ! $confirmChange) {
                $this->reject('Vui lòng xác nhận thay đổi hạn của quyết định đã áp dụng.');
            }
            if ($decision->stored_path && ! Storage::disk('local')->exists($decision->stored_path)) {
                $this->reject('Không tìm thấy tệp văn bản đã ghi nhận.');
            }
            $decision->update(['published_at' => now(), 'published_by_user_id' => $actor->id]);
            if ($decision->outcome === Decision::APPROVED) {
                $locked->forceFill(['current_due_on' => $due])->save();
                $locked->lifecycleEvents()->create([
                    'event_type' => Event::EXTENSION_APPROVED,
                    'from_stage' => $locked->lifecycle_stage, 'to_stage' => $locked->lifecycle_stage,
                    'extension_decision_id' => $decision->id, 'contract_id' => $item->contract_id,
                    'changed_by_user_id' => $actor->id, 'occurred_at' => now(),
                    'reason' => "Hạn trước công bố $previousDue. Hạn theo văn bản $due. Căn cứ ".$decision->source_reference,
                ]);
            }
            $this->notifications->toPrincipal(Notice::ExtensionPublished, $locked, $decision->id);
            $this->supervisor($locked, Notice::ExtensionPublished, $decision->id);
        });
    }

    private function checkDecision(Project $project, Application $item, string $outcome, ?string $due, ?string $exception): bool
    {
        $this->requireLatest($project, $item);
        if (! $item->supervisor_reviewed_at || $item->supervisor_reviewed_by_user_id !== $project->supervisor_lecturer_id
            || ! in_array($item->supervisor_review_outcome, ['confirmed', 'commented'], true)) {
            $this->reject('Cần kết quả xem xét của GVHD được phân công trước khi xử lý.');
        }
        if (! $item->contract || $item->contract->project_id !== $project->id) {
            $this->reject('Hợp đồng trên đơn không thuộc đề tài.');
        }
        $applied = $project->lifecycleEvents()->with('extensionDecision')->where('event_type', Event::EXTENSION_APPROVED)
            ->whereHas('extensionDecision', fn ($query) => $query->where('project_extension_request_id', $item->id))
            ->latest('id')->first();
        if ($outcome === Decision::REJECTED) {
            if ($applied) {
                $this->reject('Đơn này đã làm thay đổi hạn. Thu hồi hoặc đảo kết quả cần xử lý theo văn bản riêng.');
            }

            return false;
        }

        if ($this->contract($project)?->id !== $item->contract_id || ! $due || $due <= $item->previous_due_on->toDateString()) {
            $this->reject('Cần đúng hợp đồng đang hiệu lực và hạn được chấp thuận sau hạn ghi trên đơn.');
        }
        $expectedDue = $applied?->extensionDecision->approved_due_on ?? $item->previous_due_on;
        if ($expectedDue->toDateString() !== $project->current_due_on->toDateString()
            || ($applied && $project->lifecycleEvents()->where('event_type', Event::EXTENSION_APPROVED)->where('id', '>', $applied->id)->exists())) {
            $this->reject('Hạn đã thay đổi hoặc đã có quyết định phát sinh sau đó. Vui lòng đối chiếu căn cứ.');
        }
        if ($due < $expectedDue->toDateString()) {
            $plans = [
                $this->progress->activePlan($project)?->id,
                $this->progress->plans($project)->whereDoesntHave('planReview')->value('id'),
            ];
            if ($project->progressPeriods()->whereDate('period_end_on', '>', $due)->exists()
                || \App\Models\ProjectMilestone::query()->where('project_id', $project->id)
                    ->whereIn('plan_submission_event_id', array_filter($plans))->whereDate('planned_due_on', '>', $due)->exists()) {
                $this->reject('Hạn hiệu chỉnh mâu thuẫn với mốc của kế hoạch hiện tại hoặc kỳ báo cáo đã lưu.');
            }
        }

        if (($this->hasPriorGrant($project, $item->id) || $due > $item->previous_due_on->copy()->addMonthsNoOverflow(6)->toDateString())
            && blank($exception)) {
            $this->reject('Vượt mốc tham chiếu. Vui lòng ghi lý do ngoại lệ và căn cứ thẩm quyền của quyết định.');
        }

        return $applied !== null;
    }

    private function lock(Project $project, User $actor, string $ability): Project
    {
        $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
        Gate::forUser($actor)->authorize($ability, $locked);
        if (! $this->progress->execution($locked)) {
            $this->reject('Đề tài chưa được phép thực hiện hoặc không còn ở giai đoạn thực hiện.');
        }

        return $locked;
    }

    private function requireLatest(Project $project, Application $item): void
    {
        if ($project->extensionRequests()->orderByDesc('request_number')->value('id') !== $item->id) {
            $this->reject('Đã có đơn phát sinh sau đơn này. Giữ nguyên lịch sử và đối chiếu văn bản theo thứ tự.');
        }
    }

    private function supervisor(Project $project, Notice $type, int $source): void
    {
        $lecturer = $project->supervisorLecturer;
        if ($lecturer->role === UserRole::Lecturer && $lecturer->approved_at && $lecturer->hasVerifiedEmail()) {
            $this->notifications->record($lecturer, new InAppEventNotification($type, $source, $project->id));
        }
    }

    private function withFile(?UploadedFile $upload, Closure $action): void
    {
        if (! $upload) {
            DB::transaction(fn () => $action([]));

            return;
        }
        $disk = Storage::disk('local');
        $name = Str::uuid().'.'.strtolower($upload->getClientOriginalExtension());
        $path = 'extensions/'.$name;
        try {
            if ($upload->storeAs('extensions', $name, 'local') !== $path) {
                $this->reject('Không lưu được tệp gia hạn.');
            }
            DB::transaction(fn () => $action([
                'original_name' => Str::limit($upload->getClientOriginalName(), 255, ''),
                'stored_path' => $path, 'mime_type' => $upload->getMimeType(), 'size_bytes' => $upload->getSize(),
            ]));
        } catch (Throwable $error) {
            try {
                if (! $disk->delete($path) && $disk->exists($path)) {
                    report(new \RuntimeException('Không dọn được tệp gia hạn sau khi giao dịch thất bại.'));
                }
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
            throw $error;
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['extension' => $message]);
    }
}
