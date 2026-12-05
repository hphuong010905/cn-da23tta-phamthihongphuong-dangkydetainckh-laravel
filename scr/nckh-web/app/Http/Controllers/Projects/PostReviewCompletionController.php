<?php

namespace App\Http\Controllers\Projects;

use App\Actions\Projects\ConfirmPostReviewNotRequired;
use App\Actions\Projects\InspectPostReviewProposal;
use App\Actions\Projects\SubmitPostReviewProposal;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\StorePostReviewInspectionRequest;
use App\Http\Requests\Student\StorePostReviewSubmissionRequest;
use App\Models\Project;
use App\Support\PostReviewWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostReviewCompletionController extends Controller
{
    public function __construct(private PostReviewWorkflow $workflow) {}

    public function submit(StorePostReviewSubmissionRequest $request, Project $project, int $postReviewRequest, SubmitPostReviewProposal $submit): RedirectResponse
    {
        $this->ensureSchema();
        $submit->handle($request->user(), $project, $postReviewRequest, $request->validated(), $request->file('proposal_file'));

        return redirect()->route('student.projects.show', $project)
            ->with('status', 'Đã nộp thuyết minh hoàn thiện. Hồ sơ đang chờ cán bộ kiểm tra.');
    }

    public function inspect(StorePostReviewInspectionRequest $request, Project $project, int $postReviewRequest, int $submission, InspectPostReviewProposal $inspect): RedirectResponse
    {
        $this->ensureSchema();
        $inspection = $inspect->handle($request->user(), $project, $postReviewRequest, $submission, $request->validated());

        return redirect()->route('school-staff.projects.show', ['project' => $project, 'tab' => 'review'])
            ->with('status', $inspection->outcome->label().'.');
    }

    public function confirmNotRequired(Request $request, Project $project, int $result, ConfirmPostReviewNotRequired $confirm): RedirectResponse
    {
        Gate::authorize('managePostReview', $project);
        $this->ensureSchema();
        $data = $request->validate(['basis' => ['required', 'string', 'max:10000']], [
            'basis.*' => 'Vui lòng ghi căn cứ dưới dạng văn bản, tối đa 10.000 ký tự.',
        ]);
        $confirm->handle($request->user(), $project, $result, $data['basis']);

        return redirect()->route('school-staff.projects.show', ['project' => $project, 'tab' => 'review'])
            ->with('status', 'Đã xác nhận kết quả hội đồng không yêu cầu hoàn thiện.');
    }

    private function ensureSchema(): void
    {
        abort_unless($this->workflow->ready(), 503, 'Chức năng nộp và kiểm tra hồ sơ hoàn thiện chưa sẵn sàng.');
    }
}
