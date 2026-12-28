<?php

namespace App\Http\Requests\Accounts;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ChangeOwnPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', 'current_password:web'],
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                function (string $attribute, string $value, Closure $fail): void {
                    if (str_contains($value, "\0")) {
                        $fail('Mật khẩu mới chứa ký tự không hợp lệ.');
                    } elseif (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                        $fail('Mật khẩu mới không được vượt quá 72 byte.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'current_password.string' => 'Mật khẩu hiện tại không hợp lệ.',
            'current_password.current_password' => 'Mật khẩu hiện tại không đúng.',
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.string' => 'Mật khẩu mới không hợp lệ.',
            'password.min' => 'Mật khẩu mới cần ít nhất 8 ký tự.',
            'password.confirmed' => 'Hai lần nhập mật khẩu mới không khớp.',
        ];
    }
}
