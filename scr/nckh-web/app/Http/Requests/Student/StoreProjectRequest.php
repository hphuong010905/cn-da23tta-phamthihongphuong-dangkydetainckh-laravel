<?php

namespace App\Http\Requests\Student;

use App\Enums\UserRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreProjectRequest extends FormRequest
{
    use ValidatesProductClassifications;

    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Student && $this->user()->hasVerifiedEmail();
    }

    protected function prepareForValidation(): void
    {
        $this->prepareProductClassifications();
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }

        $members = $this->input('members');

        if (! is_array($members)) {
            return;
        }

        $normalized = [];

        foreach ($members as $member) {
            if (! is_array($member)) {
                $normalized[] = $member;
                continue;
            }

            foreach (['name', 'student_code'] as $field) {
                if (isset($member[$field]) && is_string($member[$field])) {
                    $member[$field] = trim($member[$field]);
                }
            }

            if (isset($member['email']) && is_string($member['email'])) {
                $member['email'] = mb_strtolower(trim($member['email']));
            }

            $emptyFields = empty($member['name']) && empty($member['email']) && empty($member['student_code']);
            $unknownFields = array_diff(array_keys($member), ['name', 'email', 'student_code']);

            if (! $emptyFields || $unknownFields !== []) {
                $normalized[] = $member;
            }
        }

        $this->merge(['members' => $normalized]);
    }

    public function rules(): array
    {
        return $this->productClassificationRules(required: true) + [
            'title' => ['required', 'string', 'max:255'],
            'supervisor_lecturer_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(fn (Builder $query) => $query
                    ->where('role', UserRole::Lecturer->value)
                    ->whereNotNull('email_verified_at')
                    ->whereNotNull('approved_at')),
            ],
            'members' => ['sometimes', 'array', 'max:4'],
            'members.*' => ['array'],
            'members.*.name' => ['required', 'string', 'max:255'],
            'members.*.email' => [
                'required', 'email', 'max:255', 'distinct',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && $value === mb_strtolower(trim($this->user()->email))) {
                        $fail('Email thành viên không được trùng email của chủ nhiệm.');
                    }
                },
            ],
            'members.*.student_code' => ['nullable', 'string', 'max:50', 'distinct:strict'],
            'members.*.user_id' => ['prohibited'],
            'members.*.project_id' => ['prohibited'],
            'proposal_file' => ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'],
            'principal_student_id' => ['prohibited'],
            'status' => ['prohibited'],
            'submitted_at' => ['prohibited'],
            'uploaded_by_user_id' => ['prohibited'],
            'version_number' => ['prohibited'],
            'stored_path' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return $this->productClassificationMessages() + [
            'title.required' => 'Vui lòng nhập tên đề tài.',
            'title.string' => 'Tên đề tài phải là văn bản.',
            'title.max' => 'Tên đề tài không được vượt quá 255 ký tự.',
            'supervisor_lecturer_id.required' => 'Vui lòng chọn giảng viên hướng dẫn.',
            'supervisor_lecturer_id.integer' => 'Giảng viên hướng dẫn không hợp lệ.',
            'supervisor_lecturer_id.exists' => 'Giảng viên hướng dẫn chưa đủ điều kiện hoặc không tồn tại.',
            'members.array' => 'Danh sách thành viên không hợp lệ.',
            'members.max' => 'Chỉ được khai báo tối đa 4 thành viên bổ sung.',
            'members.*.array' => 'Thông tin thành viên không hợp lệ.',
            'members.*.name.required' => 'Vui lòng nhập tên thành viên.',
            'members.*.name.string' => 'Tên thành viên phải là văn bản.',
            'members.*.name.max' => 'Tên thành viên không được vượt quá 255 ký tự.',
            'members.*.email.required' => 'Vui lòng nhập email thành viên.',
            'members.*.email.email' => 'Email thành viên không hợp lệ.',
            'members.*.email.max' => 'Email thành viên không được vượt quá 255 ký tự.',
            'members.*.email.distinct' => 'Email thành viên trong cùng đề tài không được trùng nhau.',
            'members.*.student_code.string' => 'Mã sinh viên phải là văn bản.',
            'members.*.student_code.max' => 'Mã sinh viên không được vượt quá 50 ký tự.',
            'members.*.student_code.distinct' => 'Mã sinh viên của các thành viên trong cùng đề tài không được trùng nhau.',
            'members.*.user_id.prohibited' => 'Không được tự gán tài khoản cho thành viên.',
            'members.*.project_id.prohibited' => 'Không được tự gán hồ sơ cho thành viên.',
            'proposal_file.required' => 'Vui lòng chọn một tệp thuyết minh.',
            'proposal_file.file' => 'Tệp thuyết minh không hợp lệ.',
            'proposal_file.uploaded' => 'Không thể tải tệp thuyết minh. Vui lòng chọn lại tệp.',
            'proposal_file.mimes' => 'Chỉ chấp nhận tệp PDF hoặc DOCX.',
            'proposal_file.extensions' => 'Chỉ chấp nhận tệp PDF hoặc DOCX.',
            'proposal_file.max' => 'Tệp thuyết minh không được vượt quá 10 MiB.',
            'principal_student_id.prohibited' => 'Chủ nhiệm được xác định từ tài khoản đăng nhập.',
            'status.prohibited' => 'Không được tự gán trạng thái hồ sơ.',
            'submitted_at.prohibited' => 'Không được tự gán thời điểm gửi hồ sơ.',
            'uploaded_by_user_id.prohibited' => 'Không được tự gán người tải tệp.',
            'version_number.prohibited' => 'Không được tự gán phiên bản tệp.',
            'stored_path.prohibited' => 'Không được tự gán nơi lưu tệp.',
        ];
    }
}
