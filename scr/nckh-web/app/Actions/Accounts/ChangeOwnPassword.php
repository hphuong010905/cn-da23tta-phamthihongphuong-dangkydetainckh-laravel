<?php

namespace App\Actions\Accounts;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ChangeOwnPassword
{
    public function __invoke(User $actor, #[\SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($actor, $password): void {
            $account = User::query()->lockForUpdate()->findOrFail($actor->getKey());
            abort_unless($account->role instanceof UserRole && ! $account->isLocked(), 403);

            $version = $account->passwordVersion();
            abort_if($version === null, 503, 'Tính năng đổi mật khẩu chưa sẵn sàng.');

            // Check that the account still matches the one validated by the form request.
            if ($account->getAuthPassword() !== $actor->getAuthPassword()
                || $version !== $actor->passwordVersion()
                || $account->accountStatusStamp() !== $actor->accountStatusStamp()) {
                throw ValidationException::withMessages([
                    'current_password' => 'Thông tin bảo mật đã thay đổi. Vui lòng đăng nhập lại.',
                ]);
            }

            if (Hash::check($password, $account->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
                ]);
            }

            $account->forceFill([
                'password' => Hash::make($password),
                'password_version' => $version + 1,
                'remember_token' => Str::random(60),
            ])->save();
        });
    }
}
