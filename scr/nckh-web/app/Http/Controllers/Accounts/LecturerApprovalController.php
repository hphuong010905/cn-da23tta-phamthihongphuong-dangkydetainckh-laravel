<?php

namespace App\Http\Controllers\Accounts;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LecturerApprovalController extends Controller
{
    public function index(): View
    {
        $lecturers = User::query()
            ->where('role', UserRole::Lecturer->value)
            ->whereNotNull('email_verified_at')
            ->whereNull('approved_at')
            ->orderBy('created_at')
            ->paginate(15);

        return view('accounts.pending-lecturers', ['lecturers' => $lecturers]);
    }

    public function approve(Request $request, User $lecturer): RedirectResponse
    {
        abort_unless($lecturer->role === UserRole::Lecturer, 404);
        abort_unless($lecturer->hasVerifiedEmail(), 409, 'Email của giảng viên chưa được xác minh.');

        $updated = User::query()
            ->whereKey($lecturer->getKey())
            ->where('role', UserRole::Lecturer->value)
            ->whereNotNull('email_verified_at')
            ->whereNull('approved_at')
            ->update([
                'approved_at' => now(),
                'approved_by_user_id' => $request->user()->getKey(),
            ]);

        abort_unless($updated === 1, 409, 'Tài khoản đã được xác nhận.');

        return redirect()->route('admin.lecturers.pending')
            ->with('status', 'Đã xác nhận tài khoản giảng viên.');
    }
}
