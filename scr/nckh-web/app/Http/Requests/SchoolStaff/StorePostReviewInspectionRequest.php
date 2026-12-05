<?php

namespace App\Http\Requests\SchoolStaff;

use Illuminate\Foundation\Http\FormRequest;

class StorePostReviewInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('managePostReview', $this->route('project')) ?? false;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:accept,reject'],
            'content_matches_file' => ['required', 'boolean'],
            'discrepancy_note' => ['required_if:decision,reject', 'nullable', 'string', 'max:10000'],
            'internal_note' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.*' => 'Vui lòng chọn kết quả kiểm tra hợp lệ.',
            'content_matches_file.*' => 'Vui lòng ghi nhận nội dung khai báo có khớp với tệp không.',
            'discrepancy_note.required_if' => 'Vui lòng nêu lý do hồ sơ chưa đáp ứng yêu cầu.',
            'discrepancy_note.*' => 'Nhận xét gửi chủ nhiệm phải là văn bản, tối đa 10.000 ký tự.',
            'internal_note.*' => 'Ghi chú nội bộ phải là văn bản, tối đa 10.000 ký tự.',
        ];
    }
}
