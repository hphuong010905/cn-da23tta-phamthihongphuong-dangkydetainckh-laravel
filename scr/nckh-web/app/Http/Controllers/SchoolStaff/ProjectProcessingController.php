<?php

namespace App\Http\Controllers\SchoolStaff;

use App\Actions\Projects\ReceiveProject;
use App\Actions\Projects\RequestProjectSupplementation;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolStaff\RequestProjectSupplementationRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectProcessingController extends Controller
{
    public function receive(Request $request, Project $project, ReceiveProject $receiveProject): RedirectResponse
    {
        $receiveProject->handle($request->user(), $project);

        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', 'Đã tiếp nhận hồ sơ đề tài.');
    }

    public function requestSupplementation(
        RequestProjectSupplementationRequest $request,
        Project $project,
        RequestProjectSupplementation $requestSupplementation
    ): RedirectResponse {
        $requestSupplementation->handle($request->user(), $project, $request->validated('note'));

        return redirect()->route('school-staff.projects.show', $project)
            ->with('status', 'Đã gửi yêu cầu bổ sung hồ sơ.');
    }
}
