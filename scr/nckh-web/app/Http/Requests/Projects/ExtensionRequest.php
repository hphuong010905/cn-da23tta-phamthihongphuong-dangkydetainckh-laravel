<?php

namespace App\Http\Requests\Projects;

use App\Models\ProjectExtensionDecision as Decision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ExtensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = match ($this->route()->getActionMethod()) {
            'submit' => 'submitProgress',
            'review' => 'superviseProgress',
            'record', 'publish' => 'manageExecutionDocuments',
        };

        return $this->user()->can($ability, $this->route('project'));
    }

    public function rules(): array
    {
        $text = ['required', 'string', 'max:5000'];
        $optional = ['nullable', 'string', 'max:5000'];
        $id = ['required', 'integer', 'min:1'];
        $file = ['file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'];

        return match ($this->route()->getActionMethod()) {
            'submit' => [
                'previous_request_id' => ['required', 'integer', 'min:0'],
                'contract_id' => $id,
                'previous_due_on' => ['required', 'date_format:Y-m-d'],
                'requested_due_on' => ['required', 'date_format:Y-m-d', 'after:previous_due_on'],
                'completed_work' => $text, 'remaining_work' => $text, 'reason' => $text,
                'file' => ['required', ...$file],
            ],
            'review' => [
                'outcome' => ['required', Rule::in(['confirmed', 'commented'])],
                'feedback' => ['required_if:outcome,commented', ...$optional],
            ],
            'record' => [
                'expected_version' => ['required', 'integer', 'min:0'],
                'outcome' => ['required', Rule::in([Decision::APPROVED, Decision::REJECTED])],
                'approved_due_on' => ['nullable', 'required_if:outcome,approved', 'prohibited_if:outcome,rejected', 'date_format:Y-m-d'],
                'decided_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'source_reference' => ['required', 'string', 'max:255'],
                'student_feedback' => $optional,
                'exception_reason' => $optional,
                'file' => ['nullable', ...$file],
            ],
            'publish' => [
                'confirm_release' => ['accepted'],
                'confirm_deadline_change' => ['sometimes', 'accepted'],
            ],
        };
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng điền đầy đủ thông tin bắt buộc.',
            '*.date_format' => 'Vui lòng nhập đúng định dạng ngày.',
            'requested_due_on.after' => 'Hạn đề nghị phải sau hạn hiện hành.',
            'feedback.required_if' => 'Vui lòng nhập nhận xét khi chọn kết quả Nhận xét.',
            'approved_due_on.required_if' => 'Vui lòng nhập hạn được chấp thuận.',
            'approved_due_on.prohibited_if' => 'Bỏ trống hạn mới khi không chấp thuận.',
            'decided_on.before_or_equal' => 'Ngày quyết định không được sau hôm nay.',
            'confirm_release.accepted' => 'Vui lòng xác nhận nội dung được phép công bố.',
            'confirm_deadline_change.accepted' => 'Vui lòng xác nhận thay đổi hạn theo văn bản hiệu chỉnh.',
            'file.mimes' => 'Vui lòng chọn tệp PDF hoặc DOCX.',
            'file.extensions' => 'Tệp phải có phần mở rộng PDF hoặc DOCX.',
            'file.max' => 'Dung lượng tệp tối đa là 10 MiB.',
        ];
    }
}
