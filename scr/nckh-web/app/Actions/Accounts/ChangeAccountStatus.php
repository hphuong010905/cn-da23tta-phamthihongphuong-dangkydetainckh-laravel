<?php

namespace App\Actions\Accounts;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ChangeAccountStatus
{
    public function handle(User $actor, User $account, bool $active): void
    {
        DB::transaction(function () use ($actor, $account, $active) {
            $admins = User::query()->where('role', UserRole::Admin->value)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $admin = $admins->get($actor->id);
            abort_unless($admin && $admin->hasVerifiedEmail() && ! $admin->isLocked(), 403);

            $target = $admins->get($account->id) ?? User::query()->lockForUpdate()->findOrFail($account->id);
            if (! $active && $target->is($admin)) {
                throw ValidationException::withMessages(['account' => 'Bạn không thể tự khóa tài khoản của mình.']);
            }

            if ($target->isLocked() === ! $active) {
                throw ValidationException::withMessages(['account' => 'Tài khoản đã ở trạng thái được yêu cầu.']);
            }

            if (! $active && $target->role === UserRole::Admin && $target->hasVerifiedEmail()
                && $admins->filter(fn (User $user) => $user->hasVerifiedEmail() && ! $user->isLocked())->count() <= 1) {
                throw ValidationException::withMessages(['account' => 'Phải giữ ít nhất một quản trị viên có thể đăng nhập.']);
            }

            $now = now();
            $previous = $target->accountStatusStamp();
            $stamp = $previous !== null && $now->lessThanOrEqualTo(Carbon::parse($previous))
                ? Carbon::parse($previous)->addMicrosecond()
                : $now;

            DB::table('users')->where('id', $target->id)->update([
                'is_active' => $active,
                'account_status_changed_at' => $stamp->format('Y-m-d H:i:s.u'),
                'account_status_changed_by_user_id' => $admin->id,
                'remember_token' => Str::random(60),
                'updated_at' => $now,
            ]);
        }, 3);
    }
}
