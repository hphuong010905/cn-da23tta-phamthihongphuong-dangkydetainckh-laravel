<?php

namespace App\Actions\Accounts;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class ProvisionInternalUser
{
    public function handle(array $data, UserRole $role): User
    {
        if (! in_array($role, [UserRole::SchoolStaff, UserRole::Admin], true)) {
            throw new InvalidArgumentException('Vai trò này không được cấp bằng cơ chế nội bộ.');
        }

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $role;
        $user->save();

        event(new Registered($user));

        return $user;
    }
}
