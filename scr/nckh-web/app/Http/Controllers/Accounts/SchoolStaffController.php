<?php

namespace App\Http\Controllers\Accounts;

use App\Actions\Accounts\ProvisionInternalUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\StoreSchoolStaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchoolStaffController extends Controller
{
    public function index(): View
    {
        $staff = User::query()
            ->where('role', UserRole::SchoolStaff->value)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('accounts.staff.index', ['staff' => $staff]);
    }

    public function create(): View
    {
        return view('accounts.staff.create');
    }

    public function store(StoreSchoolStaffRequest $request, ProvisionInternalUser $provisionInternalUser): RedirectResponse
    {
        $provisionInternalUser->handle(
            $request->safe()->only(['name', 'email', 'password']),
            UserRole::SchoolStaff
        );

        return redirect()->route('admin.staff.index')
            ->with('status', 'Đã cấp tài khoản cán bộ NCKH. Tài khoản cần xác minh email trước khi sử dụng.');
    }
}
