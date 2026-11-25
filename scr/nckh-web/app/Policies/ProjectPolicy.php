<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->hasVerifiedEmail() && (
            ($user->role === UserRole::Student && $project->principal_student_id === $user->getKey())
            || $user->role === UserRole::SchoolStaff
        );
    }

    public function download(User $user, Project $project): bool
    {
        return $this->view($user, $project);
    }

    public function receive(User $user, Project $project): bool
    {
        return $user->role === UserRole::SchoolStaff && $user->hasVerifiedEmail();
    }

    public function requestSupplementation(User $user, Project $project): bool
    {
        return $this->receive($user, $project);
    }

    public function submitRevision(User $user, Project $project): bool
    {
        return $user->role === UserRole::Student
            && $user->hasVerifiedEmail()
            && $project->principal_student_id === $user->getKey();
    }

    public function manageReviewSchedule(User $user, Project $project): bool
    {
        return $user->role === UserRole::SchoolStaff && $user->hasVerifiedEmail();
    }

    public function manageReviewResult(User $user, Project $project): bool
    {
        return $user->role === UserRole::SchoolStaff && $user->hasVerifiedEmail();
    }

    public function managePostReview(User $user, Project $project): bool
    {
        return $user->role === UserRole::SchoolStaff && $user->hasVerifiedEmail();
    }
}
