<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectStatus;
use App\Enums\ResearchProductType;
use App\Enums\ReviewOutcome;
use App\Enums\UserRole;
use App\Services\Projects\ProposalClassifications;
use App\Services\Projects\ResearchStatistics;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatisticsFilterRequest extends FormRequest
{
    public function rules(): array
    {
        $staff = $this->user()->role === UserRole::SchoolStaff;

        return [
            'year' => ['nullable', 'integer', 'between:1900,9999'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
            'stage' => ['nullable', Rule::in(array_keys(ResearchStatistics::STAGES))],
            'product' => ['nullable', Rule::in([...array_column(ResearchProductType::cases(), 'value'), ProposalClassifications::UNCLASSIFIED])],
            'principal' => ['nullable', 'string', 'max:255'],
            'supervisor' => [$staff ? 'nullable' : 'prohibited', 'string', 'max:255'],
            'status' => [$staff ? 'nullable' : 'prohibited', Rule::enum(ProjectStatus::class)],
            'review' => [$staff ? 'nullable' : 'prohibited', Rule::in([...array_column(ReviewOutcome::cases(), 'value'), 'unpublished'])],
            'acceptance' => [$staff ? 'nullable' : 'prohibited', Rule::in([...array_column(ReviewOutcome::cases(), 'value'), 'unpublished'])],
            'period' => [$staff ? 'nullable' : 'prohibited', 'date_format:Y-m'],
            'period_id' => [$staff ? 'nullable' : 'prohibited', 'integer', 'min:1'],
            'tab' => [$staff ? 'nullable' : 'prohibited', Rule::in(array_keys(ResearchStatistics::TABS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return ['*' => 'Giá trị bộ lọc :attribute không hợp lệ.'];
    }

    public function attributes(): array
    {
        return [
            'year' => 'năm đăng ký', 'from' => 'từ ngày đăng ký', 'to' => 'đến ngày đăng ký',
            'stage' => 'giai đoạn', 'product' => 'loại sản phẩm', 'principal' => 'chủ nhiệm',
            'supervisor' => 'giảng viên hướng dẫn', 'status' => 'trạng thái tiếp nhận',
            'review' => 'kết quả xét duyệt', 'acceptance' => 'kết quả nghiệm thu',
            'period' => 'tháng của kỳ báo cáo', 'tab' => 'nhóm thống kê', 'page' => 'số trang',
        ];
    }

    public function filters(): array
    {
        $filters = array_filter($this->validated(), fn ($value) => filled($value));

        if (! isset($filters['from']) && ! isset($filters['to'])) {
            $filters['year'] ??= (int) now()->year;
        }

        return $filters;
    }
}
