<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StorePostReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        foreach (['instructions', 'internal_note'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'project_review_minute_id' => ['required', 'integer'],
            'instructions' => ['required', 'string', 'max:10000'],
            'internal_note' => ['nullable', 'string', 'max:10000'],
            'due_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'project_id' => ['prohibited'],
            'basis_review_result_id' => ['prohibited'],
            'baseline_document_id' => ['prohibited'],
            'round_number' => ['prohibited'],
            'revision_number' => ['prohibited'],
            'superseded_at' => ['prohibited'],
            'superseded_by_user_id' => ['prohibited'],
            'supersedes_request_id' => ['prohibited'],
            'created_by_user_id' => ['prohibited'],
            'published_by_user_id' => ['prohibited'],
            'published_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'project_review_minute_id.required' => 'Vui lòng chọn biên bản làm căn cứ.',
            'project_review_minute_id.integer' => 'Biên bản được chọn không hợp lệ.',
            'instructions.required' => 'Vui lòng nhập nội dung cần hoàn thiện.',
            'instructions.string' => 'Nội dung cần hoàn thiện phải là văn bản.',
            'instructions.max' => 'Nội dung cần hoàn thiện không được quá 10.000 ký tự.',
            'internal_note.string' => 'Ghi chú nội bộ phải là văn bản.',
            'internal_note.max' => 'Ghi chú nội bộ không được quá 10.000 ký tự.',
            'due_at.date_format' => 'Hạn ghi nhận phải theo định dạng ngày giờ hợp lệ.',
            'project_id.prohibited' => 'Không được tự gán hồ sơ.',
            'basis_review_result_id.prohibited' => 'Không được tự gán kết quả hội đồng.',
            'baseline_document_id.prohibited' => 'Không được tự gán tệp thuyết minh nền.',
            'round_number.prohibited' => 'Không được tự gán vòng yêu cầu.',
            'revision_number.prohibited' => 'Không được tự gán phiên bản yêu cầu.',
            'superseded_at.prohibited' => 'Không được tự gán thời điểm thay thế.',
            'superseded_by_user_id.prohibited' => 'Không được tự gán cán bộ thay thế.',
            'supersedes_request_id.prohibited' => 'Không được tự gán yêu cầu bị thay thế.',
            'created_by_user_id.prohibited' => 'Không được tự gán người lập yêu cầu.',
            'published_by_user_id.prohibited' => 'Không được tự gán người công bố.',
            'published_at.prohibited' => 'Không được tự gán thời điểm công bố.',
        ];
    }
}
