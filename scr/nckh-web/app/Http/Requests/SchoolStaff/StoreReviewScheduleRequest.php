<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        foreach (['location', 'note'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'expected_version' => ['required', 'integer', 'min:0'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'event_type' => ['prohibited'],
            'version_number' => ['prohibited'],
            'recorded_by_user_id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'project_id' => ['prohibited'],
        ];
    }
}
