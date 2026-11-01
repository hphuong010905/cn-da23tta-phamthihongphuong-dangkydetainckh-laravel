<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class RequestProjectSupplementationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('note'))) {
            $this->merge(['note' => trim($this->input('note'))]);
        }
    }

    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:5000']];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Vui lòng nhập nội dung yêu cầu bổ sung.',
            'note.string' => 'Nội dung yêu cầu bổ sung phải là văn bản.',
            'note.max' => 'Nội dung yêu cầu bổ sung không được vượt quá 5.000 ký tự.',
        ];
    }
}
