<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\InAppNotificationType;
use App\Models\Project;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RequestProjectSupplementation
{
    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $staff, Project $project, string $note): void
    {
        $note = trim($note);
        abort_if($note === '', 422, 'Vui lòng nhập nội dung yêu cầu bổ sung.');

        DB::transaction(function () use ($staff, $project, $note): void {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('requestSupplementation', $locked);
            abort_unless($locked->status === ProjectStatus::Submitted, 409, 'Hồ sơ không ở trạng thái cho phép yêu cầu bổ sung.');
            abort_if($locked->openRevisionRequest()->exists(), 409, 'Hồ sơ đã có yêu cầu bổ sung chưa giải quyết.');

            $revisionRequest = $locked->revisionRequests()->create([
                'requested_by_user_id' => $staff->getKey(),
                'note' => $note,
                'requested_at' => now(),
            ]);
            $locked->status = ProjectStatus::SupplementationRequested;
            $locked->save();
            $locked->statusHistories()->create([
                'from_status' => ProjectStatus::Submitted->value,
                'to_status' => ProjectStatus::SupplementationRequested->value,
                'changed_by_user_id' => $staff->getKey(),
                'note' => $note,
                'created_at' => now(),
            ]);

            $this->notifications->toPrincipal(InAppNotificationType::SupplementationRequested, $locked, $revisionRequest->getKey());
        }, 1);
    }
}
