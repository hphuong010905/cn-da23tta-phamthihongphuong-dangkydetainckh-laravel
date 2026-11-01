<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectDocumentDownloadController extends Controller
{
    public function student(Request $request, int $project, int $document): StreamedResponse
    {
        $record = $request->user()->principalProjects()->findOrFail($project);

        return $this->download($record, $document);
    }

    public function schoolStaff(int $project, int $document): StreamedResponse
    {
        return $this->download(Project::query()->findOrFail($project), $document);
    }

    private function download(Project $project, int $document): StreamedResponse
    {
        Gate::authorize('download', $project);
        $file = $project->documents()->findOrFail($document);
        abort_unless(Storage::disk('local')->exists($file->stored_path), 404);

        return Storage::disk('local')->download($file->stored_path, $file->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
