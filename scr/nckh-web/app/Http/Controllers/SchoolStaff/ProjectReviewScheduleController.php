<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Actions\Projects\RecordReviewScheduleEvent;
use App\Enums\ReviewScheduleEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\CancelReviewScheduleRequest;
use App\Http\Requests\SchoolStaff\RescheduleReviewRequest;
use App\Http\Requests\SchoolStaff\StoreReviewScheduleRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class ProjectReviewScheduleController extends Controller
{
    public function store(StoreReviewScheduleRequest $request, Project $project, RecordReviewScheduleEvent $record): RedirectResponse
    {
        $record->handle($request->user(), $project, ReviewScheduleEventType::Scheduled, $request->validated());

        return $this->backToProject($project, 'Đã lập lịch thẩm định.');
    }

    public function reschedule(RescheduleReviewRequest $request, Project $project, RecordReviewScheduleEvent $record): RedirectResponse
    {
        $record->handle($request->user(), $project, ReviewScheduleEventType::Rescheduled, $request->validated());

        return $this->backToProject($project, 'Đã đổi lịch thẩm định.');
    }

    public function cancel(CancelReviewScheduleRequest $request, Project $project, RecordReviewScheduleEvent $record): RedirectResponse
    {
        $record->handle($request->user(), $project, ReviewScheduleEventType::Cancelled, $request->validated());

        return $this->backToProject($project, 'Đã hủy lịch thẩm định.');
    }

    private function backToProject(Project $project, string $message): RedirectResponse
    {
        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', $message)
            ->with('ui_tab', 'review');
    }
}
