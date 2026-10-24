<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $domain = $this->routeIs('register.student.store') ? 'st.tvu.edu.vn' : 'tvu.edu.vn';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email'),
                function (string $attribute, mixed $value, \Closure $fail) use ($domain): void {
                    if (! is_string($value) || substr(strrchr($value, '@') ?: '', 1) !== $domain) {
                        $fail("Email phải thuộc tên miền @{$domain}.");
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['prohibited'],
            'approved_at' => ['prohibited'],
            'approved_by_user_id' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'email.unique' => 'Email này đã được đăng ký.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
            'role.prohibited' => 'Không được tự chọn vai trò tài khoản.',
            'approved_at.prohibited' => 'Không được tự xác nhận tài khoản.',
            'approved_by_user_id.prohibited' => 'Không được tự xác nhận tài khoản.',
            'email_verified_at.prohibited' => 'Không được tự xác minh email.',
        ];
    }
}
