<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StorePostReviewSubmissionRequest extends FormRequest
{
    use ValidatesProductClassifications;

    protected function prepareForValidation(): void
    {
        $this->prepareProductClassifications();
    }

    public function authorize(): bool
    {
        return $this->user()?->can('submitRevision', $this->route('project')) ?? false;
    }

    public function rules(): array
    {
        return $this->productClassificationRules() + [
            'expected_attempt' => ['required', 'integer', 'min:1', 'max:3'],
            'declared_title' => ['required', 'string', 'max:255'],
            'research_field' => ['required', 'string', 'max:255'],
            'objectives' => ['required', 'string', 'max:10000'],
            'research_methods' => ['required', 'string', 'max:10000'],
            'expected_products' => ['required', 'string', 'max:10000'],
            'proposal_file' => ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'],
        ];
    }

    public function messages(): array
    {
        return $this->productClassificationMessages() + [
            'expected_attempt.*' => 'Thông tin lượt nộp không hợp lệ. Vui lòng mở lại hồ sơ.',
            'proposal_file.*' => 'Vui lòng chọn tệp thuyết minh PDF hoặc DOCX hợp lệ, tối đa 10 MiB.',
            'required' => 'Vui lòng nhập :attribute.',
            'string' => ':Attribute phải là văn bản.',
            'max.string' => ':Attribute không được vượt quá :max ký tự.',
        ];
    }

    public function attributes(): array
    {
        return [
            'declared_title' => 'tên đề tài',
            'research_field' => 'lĩnh vực nghiên cứu',
            'objectives' => 'mục tiêu',
            'research_methods' => 'phương pháp nghiên cứu',
            'expected_products' => 'sản phẩm dự kiến',
        ];
    }
}
