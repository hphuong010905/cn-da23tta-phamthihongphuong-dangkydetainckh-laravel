<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ResearchProductType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StatisticsFilterRequest;
use App\Services\Projects\ProposalClassifications;
use App\Services\Projects\ResearchStatistics;
use App\Services\Reporting\ExcelDownload;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResearchStatisticsController extends Controller
{
    public const REPORTS = [
        'registration' => 'Danh sách đề tài đăng ký',
        'review' => 'Tổng hợp kết quả xét duyệt',
        'progress' => 'Tổng hợp tiến độ thực hiện',
        'acceptance' => 'Tổng hợp kết quả nghiệm thu',
        'products' => 'Thống kê sản phẩm NCKH',
    ];

    public function index(StatisticsFilterRequest $request, ResearchStatistics $statistics): View
    {
        $filters = $request->filters();
        $ledger = $statistics->projects($request->user(), $filters);
        $lecturer = $request->user()->role === UserRole::Lecturer;
        $tab = $filters['tab'] ?? 'overview';
        $page = (int) ($filters['page'] ?? 1);
        $rows = new LengthAwarePaginator($ledger->forPage($page, 15)->values(), $ledger->count(), 15, $page,
            ['path' => $request->url(), 'query' => Arr::except($filters, 'page')]);

        return view('projects.statistics.index', [
            'filters' => $filters, 'rows' => $rows, 'lecturer' => $lecturer, 'tab' => $tab,
            'products' => $statistics->products($ledger), 'metrics' => $statistics->metrics($ledger, $tab, $lecturer),
            'stages' => $statistics->stages($ledger), 'reports' => self::REPORTS,
            'criteria' => $this->criteria($filters, $lecturer),
        ]);
    }

    public function export(StatisticsFilterRequest $request, ResearchStatistics $statistics, ExcelDownload $excel, ?string $report = null): StreamedResponse
    {
        $lecturer = $request->user()->role === UserRole::Lecturer;
        abort_unless($lecturer || isset(self::REPORTS[$report]), 404);
        $report = $lecturer ? 'supervised' : $report;
        $filters = $request->filters();
        $rows = $statistics->projects($request->user(), $filters);
        $title = self::REPORTS[$report] ?? 'Danh sách đề tài hướng dẫn';
        $tab = in_array($report, ['progress', 'acceptance', 'products'], true) ? $report : 'overview';
        $metrics = $statistics->metrics($rows, $tab, $lecturer);
        if ($report === 'products') {
            $metrics += $statistics->products($rows)['groups']->all();
            foreach ($statistics->products($rows)['types'] as $type) {
                $metrics[$type['label'].' · số đề tài'] = $type['count'];
                $metrics[$type['label'].' · tổng số lượng dự kiến đã khai báo'] = $type['quantity'] ?? 'Chưa có số lượng';
            }
        }

        return $excel->response($title, $title, [
            ...$this->criteria($filters, $lecturer), ...collect($metrics)->map(fn ($count, $label) => [$label, $count])->values()->all(),
        ], $this->headers($report), $this->reportRows($rows, $report));
    }

    private function criteria(array $filters, bool $lecturer): array
    {
        $time = isset($filters['from']) || isset($filters['to'])
            ? 'Ngày đăng ký từ '.($filters['from'] ?? 'đầu dữ liệu').' đến '.($filters['to'] ?? 'hiện tại')
            : 'Năm đăng ký '.($filters['year'] ?? '');
        $criteria = [['Phạm vi', $lecturer ? 'Đề tài do tài khoản hiện tại hướng dẫn' : 'Hồ sơ NCKH do cán bộ quản lý chung'],
            ['Tiêu chí thời gian', $time]];
        foreach (['status' => 'Trạng thái tiếp nhận', 'stage' => 'Giai đoạn', 'product' => 'Loại sản phẩm',
            'principal' => 'Chủ nhiệm', 'supervisor' => 'GVHD', 'period' => 'Tháng nằm trong thời gian kỳ tiến độ', 'period_id' => 'Mã kỳ tiến độ',
            'review' => 'Kết quả xét duyệt đã công bố', 'acceptance' => 'Kết quả nghiệm thu đã công bố'] as $key => $label) {
            if (isset($filters[$key])) {
                $value = $filters[$key];
                $criteria[] = [$label, match ($key) {
                    'status' => \App\Enums\ProjectStatus::from($value)->label(),
                    'stage' => ResearchStatistics::STAGES[$value],
                    'product' => ResearchProductType::tryFrom($value)?->label() ?? 'Chưa phân loại',
                    'review', 'acceptance' => $this->outcome($value === 'unpublished' ? null : $value),
                    default => $value,
                }];
            }
        }

        return $criteria;
    }

    private function headers(string $report): array
    {
        return ['STT', 'Mã hồ sơ', 'Tên đề tài', 'Chủ nhiệm', ...match ($report) {
            'supervised' => ['Loại sản phẩm dự kiến', 'Giai đoạn', 'Ngày bắt đầu thực hiện', 'Hạn hiện hành', 'Kết quả nghiệm thu đã công bố'],
            'review' => ['GVHD', 'Ngày đăng ký', 'Trạng thái tiếp nhận', 'Kết quả xét duyệt đã công bố', 'Kết luận hội đồng đã công bố', 'Ngày công bố'],
            'progress' => ['GVHD', 'Giai đoạn', 'Ngày bắt đầu', 'Hạn ban đầu', 'Hạn hiện hành', 'Kỳ tiến độ', 'Hạn nộp kỳ', 'Đã nộp', 'Tình trạng kỳ', 'Đã gia hạn'],
            'acceptance' => ['GVHD', 'Giai đoạn', 'Lượt hồ sơ', 'Ngày nộp', 'Kết quả nghiệm thu đã công bố', 'Ngày công bố'],
            'products' => ['GVHD', 'Loại sản phẩm dự kiến', 'Số lượng dự kiến theo loại'],
            default => ['GVHD', 'Ngày đăng ký', 'Trạng thái tiếp nhận', 'Giai đoạn', 'Loại sản phẩm dự kiến'],
        }];
    }

    private function reportRows(Collection $rows, string $report): iterable
    {
        $index = 0;
        foreach ($rows as $row) {
            $p = $row['project'];
            $stage = ResearchStatistics::STAGES[$p->lifecycle_stage ?? 'unassigned'] ?? $p->lifecycle_stage;
            $labels = implode(', ', ProposalClassifications::labels($row['products'])) ?: 'Chưa phân loại';
            $date = fn ($value) => $value?->format('d/m/Y') ?? '';
            $supervisor = $p->supervisorLecturer?->name;
            $prefix = [$p->id, $p->title, $p->principalStudent?->name];
            if ($report === 'progress') {
                foreach ($row['periods']->isEmpty() ? [null] : $row['periods'] as $period) {
                    yield [++$index, ...$prefix, $supervisor, $stage, $date($p->execution_started_on),
                        $date($p->original_due_on), $date($p->current_due_on), $period['name'] ?? 'Chưa có kỳ phù hợp', $date($period['due'] ?? null),
                        $period ? ($period['submitted'] ? 'Có' : 'Chưa') : '', self::periodLabel($period),
                        $p->extended ? 'Có' : 'Không'];
                }
                continue;
            }

            yield [++$index, ...$prefix, ...match ($report) {
                'supervised' => [$labels, $stage, $date($p->execution_started_on), $date($p->current_due_on),
                    $this->outcome($row['acceptance']?->result)],
                'review' => [$supervisor, $date($p->submitted_at), $p->status->label(),
                    $this->outcome($row['review']?->outcome->value), $row['review']?->conclusion, $date($row['review']?->publication?->published_at)],
                'acceptance' => [$supervisor, $stage, $row['application']?->attempt_number,
                    $date($row['application']?->submitted_at), $this->outcome($row['acceptance']?->result),
                    $date($row['acceptance']?->publication?->published_at)],
                'products' => [$supervisor, $labels, collect($row['products'])->map(fn ($entry) =>
                    ResearchProductType::from($entry['type'])->label().' · '.($entry['quantity'] ?? 'Chưa khai báo'))->implode(', ')],
                default => [$supervisor, $date($p->submitted_at), $p->status->label(), $stage, $labels],
            }];
        }
    }

    public static function periodLabel(?array $period): string
    {
        if ($period['cancelled'] ?? false) {
            return 'Kỳ đã hủy';
        }

        return match ($period['state'] ?? null) {
            'awaiting_lecturer' => 'Chờ GVHD xem xét',
            'awaiting_staff' => 'Chờ cán bộ xem xét',
            'received' => 'Đã tiếp nhận',
            'returned' => 'Đã trả lại',
            default => $period ? ($period['overdue'] ? 'Quá hạn chưa nộp' : 'Chưa nộp') : '',
        };
    }

    private function outcome(?string $outcome): string
    {
        return \App\Enums\ReviewOutcome::tryFrom($outcome ?? '')?->label() ?? 'Chưa công bố';
    }
}
