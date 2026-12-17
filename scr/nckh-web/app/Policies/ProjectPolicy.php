<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Projects\ProjectAcceptance;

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
        return $this->manageExecutionDocuments($user) && $this->intakeOpen($project);
    }

    public function requestSupplementation(User $user, Project $project): bool
    {
        return $this->receive($user, $project);
    }

    public function submitRevision(User $user, Project $project): bool
    {
        return $this->submitProgress($user, $project) && $this->intakeOpen($project);
    }

    public function manageReviewSchedule(User $user, Project $project): bool
    {
        return $this->receive($user, $project);
    }

    public function manageReviewResult(User $user, Project $project): bool
    {
        return $this->receive($user, $project);
    }

    public function managePostReview(User $user, Project $project): bool
    {
        return $this->receive($user, $project);
    }

    public function manageExecutionDocuments(User $user): bool
    {
        return $user->role === UserRole::SchoolStaff && $user->hasVerifiedEmail();
    }

    public function viewExecutionDocuments(User $user, Project $project): bool
    {
        return $this->view($user, $project) || (
            $user->role === UserRole::Lecturer && $user->hasVerifiedEmail() && $user->approved_at !== null
            && $project->supervisor_lecturer_id === $user->getKey()
        );
    }

    public function viewProgress(User $user, Project $project): bool
    {
        return $this->viewExecutionDocuments($user, $project) || (
            $user->role === UserRole::Student && $user->hasVerifiedEmail()
            && $project->members()->where('user_id', $user->id)->exists()
        );
    }

    public function submitProgress(User $user, Project $project): bool
    {
        return $user->role === UserRole::Student && $user->hasVerifiedEmail()
            && $project->principal_student_id === $user->getKey();
    }

    public function superviseProgress(User $user, Project $project): bool
    {
        return $user->role === UserRole::Lecturer && $this->viewExecutionDocuments($user, $project);
    }

    private function intakeOpen(Project $project): bool
    {
        return ! $project->closed_at && ! in_array($project->lifecycle_stage,
            [ProjectAcceptance::ACCEPTANCE, ProjectAcceptance::FINALIZATION, ProjectAcceptance::FAILED], true);
    }
}
