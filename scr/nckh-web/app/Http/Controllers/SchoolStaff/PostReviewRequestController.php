<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Actions\Projects\CreatePostReviewRequest;
use App\Actions\Projects\PublishPostReviewRequest;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\StorePostReviewRequest;
use App\Http\Requests\SchoolStaff\PublishPostReviewRequestRequest;
use App\Models\Project;
use App\Models\ProjectPostReviewRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;

class PostReviewRequestController extends Controller
{
    public function store(StorePostReviewRequest $request, Project $project, CreatePostReviewRequest $create): RedirectResponse
    {
        $this->ensureSchema();
        $create->handle($request->user(), $project, $request->validated());

        return $this->back($project, 'Đã lưu yêu cầu nội bộ. Sinh viên chưa thể xem yêu cầu này.');
    }

    public function replace(StorePostReviewRequest $request, Project $project, int $postReviewRequest, CreatePostReviewRequest $create): RedirectResponse
    {
        $this->ensureSchema();
        $create->handle($request->user(), $project, $request->validated(), ProjectPostReviewRequest::findOrFail($postReviewRequest));

        return $this->back($project, 'Đã lưu bản thay thế trong cùng vòng. Bản cũ vẫn được giữ trong lịch sử; sinh viên chưa thấy bản mới.');
    }

    public function publish(PublishPostReviewRequestRequest $request, Project $project, int $postReviewRequest, PublishPostReviewRequest $publish): RedirectResponse
    {
        $this->ensureSchema();
        $publish->handle($request->user(), $project, ProjectPostReviewRequest::findOrFail($postReviewRequest));

        return $this->back($project, 'Đã công bố yêu cầu hoàn thiện cho sinh viên chủ nhiệm.');
    }

    private function back(Project $project, string $message): RedirectResponse
    {
        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', $message)->with('ui_tab', 'review');
    }

    private function ensureSchema(): void
    {
        abort_unless(Schema::hasTable('project_post_review_requests') && Schema::hasTable('project_review_minute_results')
            && Schema::hasColumns('project_post_review_requests',
                ['revision_number', 'superseded_at', 'superseded_by_user_id', 'supersedes_request_id']), 503,
            'Chức năng hoàn thiện sau hội đồng chưa sẵn sàng trên cơ sở dữ liệu này.');
    }
}
