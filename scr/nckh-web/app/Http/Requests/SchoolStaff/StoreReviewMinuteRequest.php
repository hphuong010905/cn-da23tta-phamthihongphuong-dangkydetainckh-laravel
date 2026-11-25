<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreReviewMinuteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        foreach (['reference_code', 'source_reference', 'meeting_location'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'review_result_ids' => ['required', 'array', 'min:1'],
            'review_result_ids.*' => ['required', 'integer', 'distinct'],
            'reference_code' => ['nullable', 'string', 'max:100'],
            'source_reference' => ['nullable', 'string', 'max:500'],
            'meeting_on' => ['nullable', 'date_format:Y-m-d'],
            'meeting_location' => ['nullable', 'string', 'max:500'],
            'minute_file' => ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'],
            'stored_path' => ['prohibited'],
            'recorded_by_user_id' => ['prohibited'],
            'recorded_at' => ['prohibited'],
            'linked_by_user_id' => ['prohibited'],
            'linked_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'review_result_ids.required' => 'Vui lòng chọn ít nhất một kết quả hội đồng.',
            'review_result_ids.array' => 'Danh sách kết quả hội đồng không hợp lệ.',
            'review_result_ids.min' => 'Vui lòng chọn ít nhất một kết quả hội đồng.',
            'review_result_ids.*.required' => 'Kết quả hội đồng được chọn không hợp lệ.',
            'review_result_ids.*.integer' => 'Kết quả hội đồng được chọn không hợp lệ.',
            'review_result_ids.*.distinct' => 'Không được chọn trùng kết quả hội đồng.',
            'reference_code.string' => 'Số/ký hiệu phải là văn bản.',
            'reference_code.max' => 'Số/ký hiệu không được quá 100 ký tự.',
            'source_reference.string' => 'Nguồn biên bản phải là văn bản.',
            'source_reference.max' => 'Nguồn biên bản không được quá 500 ký tự.',
            'meeting_on.date_format' => 'Ngày họp phải theo định dạng ngày hợp lệ.',
            'meeting_location.string' => 'Địa điểm họp phải là văn bản.',
            'meeting_location.max' => 'Địa điểm họp không được quá 500 ký tự.',
            'minute_file.required' => 'Vui lòng chọn tệp biên bản.',
            'minute_file.file' => 'Tệp biên bản không hợp lệ.',
            'minute_file.mimes' => 'Tệp biên bản phải là PDF hoặc DOCX.',
            'minute_file.extensions' => 'Phần mở rộng tệp biên bản phải là PDF hoặc DOCX.',
            'minute_file.max' => 'Tệp biên bản không được quá 10 MiB.',
            'stored_path.prohibited' => 'Không được tự gán đường dẫn tệp.',
            'recorded_by_user_id.prohibited' => 'Không được tự gán người ghi nhận.',
            'recorded_at.prohibited' => 'Không được tự gán thời điểm ghi nhận.',
            'linked_by_user_id.prohibited' => 'Không được tự gán người liên kết.',
            'linked_at.prohibited' => 'Không được tự gán thời điểm liên kết.',
        ];
    }
}
