<?php

namespace App\Http\Controllers\Accounts;

use App\Actions\Accounts\ChangeOwnPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\ChangeOwnPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('accounts.profile', ['account' => $request->user()]);
    }

    public function updatePassword(ChangeOwnPasswordRequest $request, ChangeOwnPassword $changePassword): RedirectResponse
    {
        $changePassword($request->user(), $request->validated('password'));

        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Đã đổi mật khẩu. Vui lòng đăng nhập lại.');
    }
}
