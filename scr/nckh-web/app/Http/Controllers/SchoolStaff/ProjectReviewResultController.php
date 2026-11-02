<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Actions\Projects\PublishProjectReviewResult;
use App\Actions\Projects\RecordProjectReviewResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\CorrectReviewResultRequest;
use App\Http\Requests\SchoolStaff\PublishReviewResultRequest;
use App\Http\Requests\SchoolStaff\StoreReviewResultRequest;
use App\Models\Project;
use App\Models\ProjectReviewResult;
use Illuminate\Http\RedirectResponse;

class ProjectReviewResultController extends Controller
{
    public function store(StoreReviewResultRequest $request, Project $project, RecordProjectReviewResult $record): RedirectResponse
    {
        $record->handle($request->user(), $project, $request->validated(), false);

        return $this->backToProject($project, 'Đã ghi nhận kết quả hội đồng. Kết quả chưa được công bố cho sinh viên.');
    }

    public function correct(CorrectReviewResultRequest $request, Project $project, RecordProjectReviewResult $record): RedirectResponse
    {
        $record->handle($request->user(), $project, $request->validated(), true);

        return $this->backToProject($project, 'Đã lưu bản hiệu chỉnh. Bản này chưa được công bố cho sinh viên.');
    }

    public function publish(PublishReviewResultRequest $request, Project $project, ProjectReviewResult $result, PublishProjectReviewResult $publish): RedirectResponse
    {
        $publish->handle($request->user(), $project, $result, (int) $request->validated('expected_version'));

        return $this->backToProject($project, 'Đã công bố kết quả hội đồng cho sinh viên chủ nhiệm.');
    }

    private function backToProject(Project $project, string $message): RedirectResponse
    {
        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', $message)
            ->with('ui_tab', 'review');
    }
}
