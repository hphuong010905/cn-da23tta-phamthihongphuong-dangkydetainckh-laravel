<?php

namespace App\Http\Requests\SchoolStaff;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class ExecutionDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::SchoolStaff && $this->user()->hasVerifiedEmail();
    }

    public function rules(): array
    {
        $upload = ['file' => ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx']];
        $id = ['required', 'integer', 'min:1'];
        $action = $this->route()->getActionMethod();
        $file = str_starts_with($action, 'update') ? ['file' => ['prohibited']] : $upload;

        return match ($action) {
            'storeDecision', 'updateDecision' => $file + [
                'decision_number' => ['required', 'string', 'max:100'],
                'subject' => ['required', 'string', 'max:255'],
                'issuing_authority' => ['required', 'string', 'max:255'],
                'issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'effective_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issued_on'],
                'project_ids' => $action === 'storeDecision' ? ['required', 'array', 'list', 'min:1'] : ['prohibited'],
                'project_ids.*' => [...$id, 'distinct'],
                'supersedes_decision_id' => ['prohibited'],
                'dates' => ['sometimes', 'array'],
                'dates.*' => ['array:assigned_start_on,assigned_due_on'],
                'dates.*.assigned_start_on' => ['nullable', 'date_format:Y-m-d'],
                'dates.*.assigned_due_on' => ['nullable', 'date_format:Y-m-d'],
                'decision_type' => ['prohibited'],
            ],
            'storeContract', 'updateContract' => $file + [
                'assignment_link_id' => $action === 'storeContract' ? $id : ['prohibited'],
                'supersedes_contract_id' => ['prohibited'],
                'contract_number' => ['required', 'string', 'max:100'],
                'contract_title' => ['required', 'string', 'max:255'],
                'signed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'research_start_on' => ['nullable', 'date_format:Y-m-d'],
                'research_due_on' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('research_start_on'), 'after_or_equal:research_start_on')],
            ],
            'publishDecision', 'publishContract' => ['confirm_release' => ['accepted']],
            'start' => [
                'assignment_link_id' => $id,
                'contract_id' => $id,
                'review_result_id' => $id,
                'execution_started_on' => ['required', 'date_format:Y-m-d'],
                'current_due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:execution_started_on'],
                'reason' => ['nullable', 'string', 'max:4000'],
            ],
        };
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! in_array($this->route()->getActionMethod(), ['storeDecision', 'updateDecision'], true) || $validator->errors()->isNotEmpty()) {
                return;
            }
            foreach ($validator->validated()['dates'] ?? [] as $key => $dates) {
                if (isset($dates['assigned_start_on'], $dates['assigned_due_on'])
                    && $dates['assigned_start_on'] > $dates['assigned_due_on']) {
                    $validator->errors()->add("dates.$key.assigned_due_on", "Hạn của đề tài #$key phải từ ngày bắt đầu trở đi.");
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng nhập :attribute.',
            '*.string' => 'Giá trị :attribute phải là văn bản.',
            '*.integer' => 'Giá trị :attribute không hợp lệ.',
            '*.date_format' => 'Vui lòng nhập ngày hợp lệ cho :attribute.',
            '*.before_or_equal' => 'Ngày văn bản không được sau ngày hiện tại.',
            '*.after_or_equal' => 'Ngày kết thúc hoặc có hiệu lực phải từ ngày tương ứng trở đi.',
            '*.max' => 'Giá trị :attribute vượt độ dài cho phép.',
            'project_ids.array' => 'Vui lòng chọn đề tài từ danh sách.',
            'project_ids.*.distinct' => 'Mỗi đề tài chỉ được chọn một lần.',
            'decision_type.prohibited' => 'Chức năng này chỉ ghi nhận quyết định giao nhiệm vụ.',
            'supersedes_decision_id.prohibited' => 'Không hỗ trợ thay thế quyết định giao nhiệm vụ.',
            'supersedes_contract_id.prohibited' => 'Không hỗ trợ thay thế hợp đồng.',
            'file.prohibited' => 'Chức năng chỉnh sửa chỉ cập nhật thông tin văn bản.',
            'project_ids.prohibited' => 'Danh sách đề tài đã liên kết được giữ nguyên.',
            'assignment_link_id.prohibited' => 'Quyết định gắn với hợp đồng được giữ nguyên.',
            'file.required' => 'Vui lòng chọn tệp văn bản.',
            'file.mimes' => 'Vui lòng chọn tệp PDF hoặc DOCX.',
            'file.extensions' => 'Tệp phải có phần mở rộng PDF hoặc DOCX.',
            'file.max' => 'Dung lượng tối đa là 10 MiB.',
            'confirm_release.accepted' => 'Vui lòng xác nhận tệp được phép cung cấp cho chủ nhiệm và giảng viên hướng dẫn.',
        ];
    }

    public function attributes(): array
    {
        return [
            'decision_number' => 'số quyết định', 'subject' => 'trích yếu', 'issuing_authority' => 'cơ quan ban hành',
            'issued_on' => 'ngày ban hành', 'effective_on' => 'ngày hiệu lực', 'project_ids' => 'đề tài',
            'contract_number' => 'số hợp đồng', 'contract_title' => 'tên hợp đồng', 'signed_on' => 'ngày ký',
            'assigned_start_on' => 'ngày bắt đầu theo quyết định', 'assigned_due_on' => 'hạn theo quyết định',
            'research_start_on' => 'ngày bắt đầu theo hợp đồng', 'research_due_on' => 'hạn theo hợp đồng',
            'execution_started_on' => 'ngày bắt đầu thực hiện', 'current_due_on' => 'hạn thực hiện', 'reason' => 'lý do',
        ];
    }
}
