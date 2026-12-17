<?php

namespace App\Http\Requests\Projects;

use App\Services\Projects\ProjectProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ability = match ($this->route()->getActionMethod()) {
            'submitPlan', 'submitUpdate', 'submitReport' => 'submitProgress',
            'reviewPlan', 'reviewUpdate' => 'superviseProgress',
            'createPeriod', 'publishPeriod', 'cancelPeriod' => 'manageExecutionDocuments',
            'reviewReport' => $this->user()->can('superviseProgress', $this->route('project'))
                ? 'superviseProgress' : 'manageExecutionDocuments',
        };

        return $this->user()->can($ability, $this->route('project'));
    }

    public function rules(): array
    {
        $version = ['required', 'integer', 'min:0'];
        $text = ['required', 'string', 'max:5000'];
        $optional = ['nullable', 'string', 'max:5000'];
        $file = ['file', File::types(['pdf', 'docx'])->max('10mb'), 'extensions:pdf,docx'];
        $review = [
            'outcome' => ['required', Rule::in([ProjectProgress::CONFIRMED, ProjectProgress::RETURNED])],
            'feedback' => ['required_if:outcome,returned', ...$optional],
        ];

        return match ($this->route()->getActionMethod()) {
            'submitPlan' => [
                'previous_plan_id' => $version,
                'milestones' => ['required', 'array', 'list', 'min:1', 'max:30'],
                'milestones.*' => ['required', 'array:title,description,expected_output,planned_start_on,planned_due_on'],
                'milestones.*.title' => ['required', 'string', 'max:255'],
                'milestones.*.description' => $text,
                'milestones.*.expected_output' => $optional,
                'milestones.*.planned_start_on' => ['required', 'date_format:Y-m-d'],
                'milestones.*.planned_due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:milestones.*.planned_start_on'],
            ],
            'submitUpdate' => [
                'reported_status' => ['required', Rule::in(array_keys(ProjectProgress::MILESTONE_STATUSES))],
                'achieved_results' => $text,
                'difficulties' => $optional,
                'next_actions' => $optional,
                'file' => ['nullable', ...$file],
            ],
            'reviewPlan', 'reviewUpdate', 'reviewReport' => $review,
            'createPeriod' => [
                'month' => ['required', 'date_format:Y-m,Y-m-d'],
                'due_at' => ['required', 'date_format:Y-m-d\TH:i'],
                'instructions' => $optional,
            ],
            'publishPeriod' => [],
            'cancelPeriod' => ['reason' => $text],
            'submitReport' => [
                'previous_report_id' => $version,
                'plan_id' => ['required', 'integer', 'min:1'],
                'summary' => $text,
                'uncompleted_explanation' => $optional,
                'proposals' => $optional,
                'file' => ['required', ...$file],
            ],
        };
    }

    public function messages(): array
    {
        return [
            '*.required' => 'Vui lòng điền đầy đủ các mục bắt buộc.',
            'feedback.required_if' => 'Vui lòng nhập lý do khi trả lại.',
            '*.date_format' => 'Ngày hoặc giờ không đúng định dạng.',
            '*.after_or_equal' => 'Hạn của mốc phải từ ngày bắt đầu trở đi.',
            '*.max' => 'Dữ liệu vượt giới hạn cho phép.',
            '*.in' => 'Giá trị đã chọn không hợp lệ.',
            'file.mimes' => 'Tệp phải là PDF hoặc DOCX.',
            'file.extensions' => 'Tệp phải có phần mở rộng PDF hoặc DOCX.',
            'file.max' => 'Dung lượng tệp tối đa là 10 MiB.',
        ];
    }
}
