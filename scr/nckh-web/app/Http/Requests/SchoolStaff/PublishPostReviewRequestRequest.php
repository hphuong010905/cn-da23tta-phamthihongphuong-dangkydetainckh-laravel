<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class PublishPostReviewRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    public function rules(): array
    {
        return [
            'project_id' => ['prohibited'],
            'basis_review_result_id' => ['prohibited'],
            'published_by_user_id' => ['prohibited'],
            'published_at' => ['prohibited'],
            'superseded_at' => ['prohibited'],
            'superseded_by_user_id' => ['prohibited'],
            'supersedes_request_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'project_id.prohibited' => 'Không được tự gán hồ sơ.',
            'basis_review_result_id.prohibited' => 'Không được tự gán kết quả hội đồng.',
            'published_by_user_id.prohibited' => 'Không được tự gán người công bố.',
            'published_at.prohibited' => 'Không được tự gán thời điểm công bố.',
            'superseded_at.prohibited' => 'Không được tự gán thời điểm thay thế.',
            'superseded_by_user_id.prohibited' => 'Không được tự gán cán bộ thay thế.',
            'supersedes_request_id.prohibited' => 'Không được tự gán yêu cầu bị thay thế.',
        ];
    }
}
