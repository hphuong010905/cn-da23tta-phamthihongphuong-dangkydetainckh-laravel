<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Services\Projects\StudentResearchOverview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleHomeController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return match ($request->user()->role) {
            UserRole::Student => redirect()->route('app.student'),
            UserRole::Lecturer => $request->user()->approved_at === null
                ? redirect()->route('account.approval-pending')
                : redirect()->route('app.lecturer'),
            UserRole::SchoolStaff => redirect()->route('app.school-staff'),
            UserRole::Admin => redirect()->route('app.admin'),
            default => abort(403),
        };
    }

    public function student(Request $request, StudentResearchOverview $overview): View
    {
        return view('auth.role-home', ['role' => UserRole::Student, 'overview' => $overview->forStudent($request->user())]);
    }

    public function lecturer(): View
    {
        return $this->show(UserRole::Lecturer);
    }

    public function schoolStaff(): View
    {
        return $this->show(UserRole::SchoolStaff);
    }

    public function admin(): View
    {
        return $this->show(UserRole::Admin);
    }

    public function pending(Request $request): View|RedirectResponse
    {
        return $request->user()->approved_at !== null
            ? redirect()->route('app.lecturer')
            : view('auth.approval-pending');
    }

    private function show(UserRole $role): View
    {
        return view('auth.role-home', ['role' => $role]);
    }
}
