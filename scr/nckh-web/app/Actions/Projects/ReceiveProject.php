<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\InAppNotificationType;
use App\Models\Project;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReceiveProject
{
    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $staff, Project $project): void
    {
        DB::transaction(function () use ($staff, $project): void {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->getKey());
            Gate::forUser($staff)->authorize('receive', $locked);
            abort_unless($locked->status === ProjectStatus::Submitted, 409, 'Hồ sơ không ở trạng thái chờ tiếp nhận.');
            abort_if($locked->openRevisionRequest()->exists(), 409, 'Hồ sơ còn yêu cầu bổ sung chưa giải quyết.');

            $locked->status = ProjectStatus::Received;
            $locked->save();
            $history = $locked->statusHistories()->create([
                'from_status' => ProjectStatus::Submitted->value,
                'to_status' => ProjectStatus::Received->value,
                'changed_by_user_id' => $staff->getKey(),
                'created_at' => now(),
            ]);

            $this->notifications->toPrincipal(InAppNotificationType::ProjectReceived, $locked, $history->getKey());
        }, 1);
    }
}
