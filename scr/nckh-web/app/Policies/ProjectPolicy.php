<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->role === UserRole::Student
            && $user->hasVerifiedEmail()
            && $project->principal_student_id === $user->getKey();
    }

    public function download(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }
}
