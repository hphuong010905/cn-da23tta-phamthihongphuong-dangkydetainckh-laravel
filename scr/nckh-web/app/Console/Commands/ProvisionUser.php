<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProvisionUser extends Command
{
    protected $signature = 'user:provision {role : school_staff hoặc admin} {--name=} {--email=}';

    protected $description = 'Cấp tài khoản nội bộ cho cán bộ NCKH hoặc quản trị viên';

    public function handle(): int
    {
        $role = UserRole::tryFrom($this->argument('role'));

        if (! in_array($role, [UserRole::SchoolStaff, UserRole::Admin], true)) {
            $this->error('Chỉ có thể cấp tài khoản school_staff hoặc admin.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->option('name') ?: $this->ask('Họ và tên'),
            'email' => mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Email')))),
            'password' => $this->secret('Mật khẩu'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email đã tồn tại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $role;
        $user->save();

        event(new Registered($user));
        $this->info('Đã tạo tài khoản. Người dùng cần xác minh email trước khi truy cập.');

        return self::SUCCESS;
    }
}
