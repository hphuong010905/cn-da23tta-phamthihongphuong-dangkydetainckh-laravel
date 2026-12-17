<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class PublishReviewResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    public function rules(): array
    {
        return [
            'confirm_publication' => ['accepted'],
            'expected_version' => ['required', 'integer', 'min:1'],
            'project_id' => ['prohibited'],
            'project_review_result_id' => ['prohibited'],
            'published_by_user_id' => ['prohibited'],
            'published_at' => ['prohibited'],
        ];
    }
}
