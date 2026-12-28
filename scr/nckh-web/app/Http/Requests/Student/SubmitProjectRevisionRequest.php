<?php

namespace App\Http\Requests\Student;

use App\Enums\UserRole;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SubmitProjectRevisionRequest extends FormRequest
{
    use ValidatesProductClassifications;

    protected function prepareForValidation(): void
    {
        $this->prepareProductClassifications();
    }

    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Student
            && $this->user()->hasVerifiedEmail()
            && Project::query()
                ->whereKey($this->route('project'))
                ->where('principal_student_id', $this->user()->getKey())
                ->exists();
    }

    public function rules(): array
    {
        return $this->productClassificationRules() + [
            'proposal_file' => ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'],
            'title' => ['prohibited'],
            'principal_student_id' => ['prohibited'],
            'supervisor_lecturer_id' => ['prohibited'],
            'members' => ['prohibited'],
            'status' => ['prohibited'],
            'version_number' => ['prohibited'],
            'stored_path' => ['prohibited'],
            'uploaded_by_user_id' => ['prohibited'],
            'resolved_document_id' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return $this->productClassificationMessages() + [
            'proposal_file.required' => 'Vui lòng chọn một tệp thuyết minh.',
            'proposal_file.file' => 'Tệp thuyết minh không hợp lệ.',
            'proposal_file.uploaded' => 'Không thể tải tệp thuyết minh. Vui lòng chọn lại tệp.',
            'proposal_file.mimes' => 'Chỉ chấp nhận tệp PDF hoặc DOCX.',
            'proposal_file.extensions' => 'Chỉ chấp nhận tệp PDF hoặc DOCX.',
            'proposal_file.max' => 'Tệp thuyết minh không được vượt quá 10 MiB.',
            'title.prohibited' => 'Không được sửa tên đề tài khi nộp bổ sung.',
            'principal_student_id.prohibited' => 'Không được thay đổi chủ nhiệm.',
            'supervisor_lecturer_id.prohibited' => 'Không được thay đổi giảng viên hướng dẫn.',
            'members.prohibited' => 'Không được thay đổi thành viên khi nộp bổ sung.',
            'status.prohibited' => 'Không được tự gán trạng thái.',
            'version_number.prohibited' => 'Không được tự gán phiên bản tệp.',
            'stored_path.prohibited' => 'Không được tự gán nơi lưu tệp.',
            'uploaded_by_user_id.prohibited' => 'Không được tự gán người tải tệp.',
            'resolved_document_id.prohibited' => 'Không được tự giải quyết yêu cầu bổ sung.',
        ];
    }
}
