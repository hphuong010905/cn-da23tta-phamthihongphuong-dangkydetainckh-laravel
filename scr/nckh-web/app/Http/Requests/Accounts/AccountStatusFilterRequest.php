<?php

namespace App\Http\Requests\Accounts;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountStatusFilterRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'email' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:255'],
            'activity' => ['nullable', Rule::in(['active', 'locked'])],
            'verification' => ['nullable', Rule::in(['verified', 'unverified'])],
            'approval' => ['nullable', Rule::in(['approved', 'unapproved'])],
            'role' => ['nullable', 'bail', 'string', Rule::in(array_column(UserRole::cases(), 'value'))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.*' => 'Nội dung tìm theo họ tên hoặc email không hợp lệ.',
            'activity.in' => 'Trạng thái tài khoản không hợp lệ.',
            'verification.in' => 'Trạng thái xác minh không hợp lệ.',
            'approval.in' => 'Trạng thái phê duyệt không hợp lệ.',
            'email.string' => 'Giá trị tìm kiếm email không hợp lệ.',
            'email.max' => 'Nội dung tìm theo email không được vượt quá 255 ký tự.',
            'role.string' => 'Vai trò được chọn không hợp lệ.',
            'role.in' => 'Vai trò được chọn không hợp lệ.',
            'page.integer' => 'Số trang không hợp lệ.',
            'page.min' => 'Số trang không hợp lệ.',
        ];
    }

    public function filters(): array
    {
        return array_filter($this->validated(), fn ($value) => $value !== null && $value !== '');
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.accounts.index');
    }
}
