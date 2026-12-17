<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        foreach (['conclusion', 'recommendation_note', 'source_reference'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'expected_version' => ['required', 'integer', Rule::in([$this->route('result') ? 1 : 0])],
            'reviewed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'outcome' => ['required', Rule::in(array_column(ReviewOutcome::cases(), 'value'))],
            'conclusion' => ['required', 'string', 'max:10000'],
            'recommendation_note' => ['nullable', 'string', 'max:5000'],
            'source_reference' => ['required', 'string', 'max:500'],
            'meeting_completed_confirmation' => ['accepted'],
            'reviewed_document_id' => [
                'nullable', 'integer',
                Rule::exists('project_documents', 'id')->where('project_id', $this->route('project')?->getKey()),
            ],
            'correction_reason' => ['prohibited'],
            'project_id' => ['prohibited'],
            'version_number' => ['prohibited'],
            'recorded_by_user_id' => ['prohibited'],
            'recorded_at' => ['prohibited'],
            'published_by_user_id' => ['prohibited'],
            'published_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'meeting_completed_confirmation.accepted' => 'Vui lòng xác nhận Hội đồng đã hoàn thành đánh giá dựa trên tài liệu hợp lệ.',
        ];
    }
}
