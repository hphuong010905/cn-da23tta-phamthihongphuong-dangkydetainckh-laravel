<?php

namespace App\Http\Controllers\Notifications;

use App\Enums\InAppNotificationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $destination = $this->destination($request, $item);
        $item->markAsRead();

        return $destination
            ? redirect()->to($destination)
            : redirect()->route('notifications.index')->with('status', 'Nội dung liên quan hiện không thể mở.');
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }

    private function destination(Request $request, DatabaseNotification $notification): ?string
    {
        $type = InAppNotificationType::tryFrom($notification->type);
        $data = $notification->data;
        if (! $type || ! is_array($data) || ($data['action'] ?? null) !== $type->action()) {
            return null;
        }

        if ($type === InAppNotificationType::LecturerApproved) {
            return $request->user()->role === UserRole::Lecturer && $request->user()->approved_at !== null
                ? route('app.lecturer')
                : null;
        }

        $projectId = $data['project_id'] ?? null;
        if (! is_int($projectId) || $projectId < 1) {
            return null;
        }

        $project = Project::find($projectId);
        if ($type->action() === 'project_acceptance') {
            return $project && Gate::forUser($request->user())->allows('viewProgress', $project)
                ? route('acceptance.show', $project)
                : null;
        }
        if ($type->action() === 'project_extensions') {
            return $project && Gate::forUser($request->user())->allows('viewExecutionDocuments', $project)
                ? route('extensions.show', $project)
                : null;
        }
        if ($type->action() === 'project_progress') {
            return $project && Gate::forUser($request->user())->allows('viewProgress', $project)
                ? route('progress.show', $project)
                : null;
        }
        if ($type->action() === 'execution_documents') {
            return $project && Gate::forUser($request->user())->allows('viewExecutionDocuments', $project)
                ? route('execution.show', $project)
                : null;
        }
        if (! $project || ! Gate::forUser($request->user())->allows('view', $project)) {
            return null;
        }

        return match ($type->action()) {
            'student_project' => $request->user()->role === UserRole::Student
                ? route('student.projects.show', $project)
                : null,
            'staff_project' => $request->user()->role === UserRole::SchoolStaff
                ? route('school-staff.projects.show', $project)
                : null,
            default => null,
        };
    }
}
