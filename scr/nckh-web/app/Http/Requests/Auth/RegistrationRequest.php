<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
{
    public const DUPLICATE_STUDENT_CODE = 'Mã số sinh viên này đã được đăng ký.';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }

        if ($this->routeIs('register.student.store')) {
            $studentCode = $this->input('student_code');
            $className = $this->input('class_name');

            if (is_string($studentCode)) {
                $this->merge(['student_code' => mb_strtoupper(trim($studentCode))]);
            }

            if (is_string($className)) {
                $this->merge(['class_name' => trim($className)]);
            }
        }
    }

    public function rules(): array
    {
        $student = $this->routeIs('register.student.store');
        $domain = $student ? 'st.tvu.edu.vn' : 'tvu.edu.vn';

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
            'student_code' => $student
                ? ['bail', 'required', 'string', 'max:50', Rule::unique('users', 'student_code')]
                : ['prohibited'],
            'class_name' => $student ? ['bail', 'required', 'string', 'max:255'] : ['prohibited'],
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
            'student_code.required' => 'Vui lòng nhập mã số sinh viên.',
            'student_code.string' => 'Mã số sinh viên phải là văn bản.',
            'student_code.max' => 'Mã số sinh viên không được vượt quá 50 ký tự.',
            'student_code.unique' => self::DUPLICATE_STUDENT_CODE,
            'student_code.prohibited' => 'Mã số sinh viên chỉ áp dụng khi đăng ký tài khoản sinh viên.',
            'class_name.required' => 'Vui lòng nhập lớp.',
            'class_name.string' => 'Lớp phải là văn bản.',
            'class_name.max' => 'Lớp không được vượt quá 255 ký tự.',
            'class_name.prohibited' => 'Lớp chỉ áp dụng khi đăng ký tài khoản sinh viên.',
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
