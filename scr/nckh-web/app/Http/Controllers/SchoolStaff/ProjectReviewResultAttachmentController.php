<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Enums\ReviewResultAttachmentStatus;
use App\Actions\Projects\AddReviewResultAttachments;
use App\Actions\Projects\RemoveReviewResultAttachment;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\StoreReviewResultAttachmentsRequest;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use App\Models\ProjectReviewResultAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectReviewResultAttachmentController extends Controller
{
    public function store(
        StoreReviewResultAttachmentsRequest $request,
        Project $project,
        ProjectReviewResult $result,
        AddReviewResultAttachments $add,
    ): RedirectResponse|JsonResponse {
        $this->ensureSchema();
        $add->handle($request->user(), $project, $result, $request->validated('attachments'));

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã lưu tệp chứng cứ nội bộ.'], 201);
        }

        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', 'Đã lưu tệp chứng cứ cho bản kết quả chưa công bố.')
            ->with('ui_tab', 'review');
    }

    public function download(
        Project $project,
        ProjectReviewResult $result,
        string $attachment,
    ): StreamedResponse {
        $this->ensureSchema();
        Gate::authorize('manageExecutionDocuments', $project);
        $attachment = ProjectReviewResultAttachment::query()->findOrFail($attachment);
        abort_unless($result->project_id === $project->getKey()
            && $attachment->project_review_result_id === $result->getKey(), 404);
        abort_unless($attachment->status === ReviewResultAttachmentStatus::Active, 404);
        abort_unless(Storage::disk('local')->exists($attachment->stored_path), 404);

        return Storage::disk('local')->download($attachment->stored_path, $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(
        Project $project,
        ProjectReviewResult $result,
        string $attachment,
        RemoveReviewResultAttachment $remove,
    ): RedirectResponse {
        $this->ensureSchema();
        $attachment = ProjectReviewResultAttachment::query()->findOrFail($attachment);
        $completed = $remove->handle(auth()->user(), $project, $result, $attachment);

        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', $completed
                ? 'Đã xóa tệp chứng cứ khỏi bản kết quả chưa công bố.'
                : 'Tệp đã được đánh dấu chờ xóa. Cần chạy tác vụ dọn tệp chứng cứ.')
            ->with('ui_tab', 'review');
    }

    private function ensureSchema(): void
    {
        abort_unless(Schema::hasTable('project_review_result_attachments'), 503,
            'Chức năng tệp chứng cứ chưa sẵn sàng trên cơ sở dữ liệu này.');
    }
}
