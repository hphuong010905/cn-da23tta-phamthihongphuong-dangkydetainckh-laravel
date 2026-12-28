<?php

namespace App\Http\Controllers\Student;

use App\Actions\Projects\SubmitProjectRevision;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmitProjectRevisionRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class ProjectRevisionController extends Controller
{
    public function store(SubmitProjectRevisionRequest $request, Project $project, SubmitProjectRevision $submitRevision): RedirectResponse
    {
        $submitRevision->handle($request->user(), $project, $request->file('proposal_file'), $request->validated('product_classifications'));

        return redirect()->route('student.projects.show', $project)
            ->with('status', 'Đã nộp hồ sơ bổ sung.');
    }
}
