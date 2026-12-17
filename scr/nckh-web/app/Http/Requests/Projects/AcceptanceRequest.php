<?php

namespace App\Http\Requests\Projects;

use App\Services\Projects\ProjectAcceptance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class AcceptanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = match ($this->route()->getActionMethod()) {
            'submit', 'submitFinal' => 'submitProgress',
            'review' => 'superviseProgress',
            default => 'manageExecutionDocuments',
        };

        return $this->user()->can($ability, $this->route('project'));
    }

    public function rules(): array
    {
        $id = ['required', 'integer', 'min:1'];
        $version = ['required', 'integer', 'min:0'];
        $text = ['required', 'string', 'max:5000'];
        $note = ['nullable', 'string', 'max:5000'];
        $file = ['required', 'file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'];
        $group = [
            'files' => ['required', 'array:report,product'],
            'files.report' => $file,
            'files.product' => ['required', 'file', File::types(['pdf', 'docx', 'zip'])->max('10mb'), 'extensions:pdf,docx,zip'],
        ];
        $review = [
            'outcome' => ['required', Rule::in(['confirmed', 'returned'])],
            'feedback' => ['required_if:outcome,returned', ...$note],
        ];
        $decision = [
            'decision_number' => ['required', 'string', 'max:100'],
            'issuing_authority' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'issued_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'effective_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issued_on'],
            'file' => $file,
        ];

        return match ($this->route()->getActionMethod()) {
            'submit' => $group + [
                'previous_request_id' => $version, 'contract_id' => $id, 'current_due_on' => ['required', 'date_format:Y-m-d'],
                'completion_summary' => $text, 'products_summary' => $text,
            ],
            'review', 'inspect', 'reviewFinal' => $review,
            'council' => $decision,
            'authority' => $decision + ['purpose' => ['required', Rule::in([...array_keys(ProjectAcceptance::CLOSURES), ProjectAcceptance::REEXAM])]],
            'schedule' => [
                'operation' => ['required', Rule::in(['scheduled', 'rescheduled', 'cancelled'])],
                'expected_version' => $version,
                'scheduled_at' => ['nullable', 'required_unless:operation,cancelled', 'date_format:Y-m-d\TH:i'],
                'location' => ['nullable', 'required_unless:operation,cancelled', 'string', 'max:255'],
                'reason' => ['required_unless:operation,scheduled', ...$note],
            ],
            'recordResult', 'updateResult' => [
                'expected_version' => $version, 'schedule_id' => $id,
                'evaluated_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'result' => ['required', Rule::in([ProjectAcceptance::PASSED, ProjectAcceptance::NOT_PASSED])],
                'classification' => ['nullable', 'string', 'max:30'],
                'average_score' => ['nullable', 'numeric', 'between:0,999.99', 'decimal:0,2'],
                'vote_count' => ['nullable', 'integer', 'between:0,4294967295'],
                'conclusion' => $text, 'feedback' => $note,
                'source_reference' => ['required', 'string', 'max:255'],
                'correction_reason' => ['prohibited'],
                'finalization_due_at' => ['nullable', 'prohibited_if:result,failed', 'date_format:Y-m-d\TH:i'],
                'evidence' => $this->isMethod('PATCH') ? ['nullable', ...array_slice($file, 1)] : $file,
            ],
            'publish' => ['confirm_publication' => ['accepted']],
            'submitFinal' => $group + ['result_id' => $id, 'previous_submission_id' => $version],
            'close' => [
                'closure' => ['required', Rule::in(array_keys(ProjectAcceptance::CLOSURES))],
                'decision_link_id' => ['nullable', 'integer', 'min:1'],
                'authority_reference' => ['required_without:decision_link_id', ...$note],
                'reason' => $text, 'confirm_closure' => ['accepted'],
            ],
        };
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng điền hoặc tải lên dữ liệu bắt buộc.',
            '*.date_format' => 'Ngày hoặc giờ không đúng định dạng.',
            '*.mimes' => 'Tệp không đúng định dạng được yêu cầu.',
            '*.extensions' => 'Phần mở rộng của tệp không được hỗ trợ.',
            '*.max' => 'Dữ liệu vượt giới hạn cho phép.',
            '*.accepted' => 'Vui lòng xác nhận thao tác.',
            'feedback.required_if' => 'Vui lòng ghi lý do trả lại.',
            'reason.required_unless' => 'Vui lòng ghi lý do khi điều chỉnh hoặc hủy lịch.',
            'authority_reference.required_without' => 'Vui lòng ghi rõ số và căn cứ có thẩm quyền nếu chưa liên kết văn bản.',
        ];
    }
}
