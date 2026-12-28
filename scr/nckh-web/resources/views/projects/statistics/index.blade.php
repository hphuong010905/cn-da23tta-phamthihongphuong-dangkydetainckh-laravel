@extends('layouts.portal')

@section('title', $lecturer ? 'Thống kê đề tài hướng dẫn' : 'Thống kê NCKH')

@section('content')
    @php
        $indexRoute = $lecturer ? 'lecturer.statistics.index' : 'staff.statistics.index';
        $query = \Illuminate\Support\Arr::except($filters, 'page');
    @endphp
    <h1 class="mb-2 text-2xl font-bold text-site-footer sm:text-3xl">{{ $lecturer ? 'Thống kê đề tài hướng dẫn' : 'Thống kê NCKH' }}</h1>
    @if (! $lecturer)
        <nav aria-label="Nhóm thống kê" class="my-4 flex flex-wrap gap-2">
            @foreach (\App\Services\Projects\ResearchStatistics::TABS as $key => $label)
                <a href="{{ route($indexRoute, array_replace($query, ['tab' => $key])) }}"
                    @if ($tab === $key) aria-current="page" @endif
                    @class(['portal-button-secondary', '!bg-blue-100 !text-blue-950' => $tab === $key])>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
    <form method="GET" action="{{ route($indexRoute) }}" class="portal-panel my-4 grid gap-3 md:grid-cols-3 xl:grid-cols-4">
        @unless ($lecturer)<input type="hidden" name="tab" value="{{ $tab }}">@endunless
        <label class="portal-field">Năm đăng ký
            <input type="number" name="year" min="1900" max="9999" value="{{ $filters['year'] ?? '' }}">
        </label>
        <label class="portal-field">Từ ngày đăng ký
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </label>
        <label class="portal-field">Đến ngày đăng ký
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </label>
        <label class="portal-field">Giai đoạn
            <select name="stage">
                <option value="">Tất cả giai đoạn</option>
                @foreach (\App\Services\Projects\ResearchStatistics::STAGES as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['stage'] ?? null) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <x-site.product-filter :selected="$filters['product'] ?? null" />
        <label class="portal-field">Chủ nhiệm đề tài
            <input type="search" name="principal" value="{{ $filters['principal'] ?? '' }}">
        </label>
        @unless ($lecturer)
            <label class="portal-field">Giảng viên hướng dẫn
                <input type="search" name="supervisor" value="{{ $filters['supervisor'] ?? '' }}">
            </label>
            <label class="portal-field">Trạng thái tiếp nhận
                <select name="status">
                    <option value="">Tất cả trạng thái</option>
                    @foreach (\App\Enums\ProjectStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>
            @foreach (['review' => 'Kết quả xét duyệt', 'acceptance' => 'Kết quả nghiệm thu'] as $key => $label)
                <label class="portal-field">{{ $label }}
                    <select name="{{ $key }}">
                        <option value="">Tất cả kết quả</option>
                        <option value="unpublished" @selected(($filters[$key] ?? null) === 'unpublished')>Chưa công bố</option>
                        @foreach (\App\Enums\ReviewOutcome::cases() as $outcome)
                            <option value="{{ $outcome->value }}" @selected(($filters[$key] ?? null) === $outcome->value)>{{ $outcome->label() }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label class="portal-field">Tháng của kỳ báo cáo
                <input type="month" name="period" value="{{ $filters['period'] ?? '' }}">
            </label>
            <label class="portal-field">Mã kỳ báo cáo
                <input type="number" name="period_id" min="1" value="{{ $filters['period_id'] ?? '' }}">
            </label>
        @endunless
        <div class="flex flex-wrap items-end gap-2">
            <button class="portal-button">Áp dụng</button>
            <a class="portal-button-secondary" href="{{ route($indexRoute, $lecturer ? [] : ['tab' => $tab]) }}">Đặt lại</a>
        </div>
        <p class="text-sm text-slate-600 md:col-span-full">Khoảng ngày đăng ký được ưu tiên khi có nhập. Chỉ tính kết quả đã công bố.</p>
        @if ($errors->any())<p class="text-sm text-red-700 md:col-span-full" role="alert">{{ $errors->first() }}</p>@endif
    </form>

    <p class="mb-3 text-sm text-slate-700">{{ collect($criteria)->map(fn ($item) => implode(' · ', $item))->implode(' | ') }}</p>
    <x-site.metrics :metrics="$metrics" />
    @if ($tab === 'progress')
        <p class="mt-3 text-sm text-slate-600">Đề tài có nhiều kỳ có thể xuất hiện ở nhiều chỉ số. Quá hạn chỉ tính kỳ đã công bố, chưa hủy và chưa có lượt nộp.</p>
    @endif
    @if ($tab === 'overview' && ! $lecturer && $stages->isNotEmpty())
        <h2 class="mb-2 mt-5 font-semibold">Giai đoạn hiện tại</h2>
        <x-site.metrics :metrics="$stages" />
    @endif

    @if ($lecturer || $tab === 'products')
        <div class="portal-panel mt-5">
            <h2 class="font-bold text-site-footer">Phân bố theo sản phẩm dự kiến</h2>
            <p class="my-2 text-sm text-slate-700">Mỗi đề tài có thể thuộc nhiều loại. Tổng đề tài tính theo hồ sơ duy nhất.</p>
            <div class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                @foreach ($products['groups'] as $group => $total)
                    <span>{{ $group }} · {{ $total }} đề tài</span>
                @endforeach
                <a class="text-blue-800 underline" href="{{ route($indexRoute, array_replace($query, ['product' => 'unclassified'])) }}">Chưa phân loại · {{ $products['unclassified'] }}</a>
                @if ($products['unpublished'])<span>Chưa công bố phân loại · {{ $products['unpublished'] }}</span>@endif
            </div>
            <ul class="grid gap-2 lg:grid-cols-2">
                @foreach ($products['types'] as $key => $type)
                    <li class="min-w-0 rounded-lg bg-slate-50 p-2 text-sm">
                        <a class="font-medium text-blue-800 hover:underline" href="{{ route($indexRoute, array_replace($query, ['product' => $key])) }}">{{ $type['label'] }}</a>
                        <div class="flex flex-wrap items-center gap-2">
                            <meter class="w-full max-w-36" aria-label="{{ $type['label'] }}" min="0" max="{{ max(1, $rows->total()) }}" value="{{ $type['count'] }}">{{ $type['count'] }}</meter>
                            <span>{{ $type['count'] }} đề tài</span>
                            @if ($type['quantity'] !== null)<span>· {{ $type['quantity'] }} dự kiến đã khai báo</span>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="my-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-site-footer">Danh sách đề tài ({{ $rows->total() }})</h2>
        <div class="flex flex-wrap gap-2">
            @if ($lecturer)
                <a class="portal-button-secondary" href="{{ route('lecturer.statistics.export', $query) }}">Xuất danh sách XLSX</a>
            @else
                @foreach ($reports as $key => $label)
                    <a class="portal-button-secondary" href="{{ route('staff.statistics.export', ['report' => $key] + $query) }}">{{ $label }} · XLSX</a>
                @endforeach
            @endif
        </div>
    </div>

    @forelse ($rows as $row)
        @php($project = $row['project'])
        <article class="portal-panel mb-3 min-w-0 break-words">
            <a class="font-semibold text-blue-800 hover:underline" href="{{ route($lecturer ? 'execution.show' : 'school-staff.projects.show', $project) }}">#{{ $project->id }} · {{ $project->title }}</a>
            <p class="text-sm text-slate-700">{{ $project->principalStudent?->name }}@unless($lecturer) · GVHD {{ $project->supervisorLecturer?->name }}@endunless</p>
            <div class="my-2 flex flex-wrap items-center gap-2">
                @unless ($lecturer)<x-site.project-status :status="$project->status" />@endunless
                <x-site.project-stage :stage="$project->lifecycle_stage" fallback="Chưa xác lập giai đoạn" />
                @if ($project->current_due_on)<span class="portal-meta">Hạn hiện hành {{ $project->current_due_on->format('d/m/Y') }}</span>@endif
            </div>
            <x-site.project-products :products="\App\Services\Projects\ProposalClassifications::labels($row['products'])" />
            @if ($tab === 'overview' && ! $lecturer)
                <p class="text-sm text-slate-600">Xét duyệt · {{ $row['review']?->outcome->label() ?? 'Chưa công bố' }}</p>
            @endif
            @if ($tab === 'acceptance' || $lecturer)
                <p class="text-sm text-slate-600">Nghiệm thu · {{ \App\Enums\ReviewOutcome::tryFrom($row['acceptance']?->result ?? '')?->label() ?? 'Chưa công bố' }}</p>
            @endif
            @if ($tab === 'progress')
                <ul class="mt-2 space-y-1 text-sm text-slate-700">
                    @forelse ($row['periods'] as $period)
                        <li><a class="text-blue-800 underline" href="{{ route('progress.show', $project) }}">{{ $period['name'] }}</a> · <a class="text-blue-800 underline" href="{{ route($indexRoute, array_replace($query, ['period_id' => $period['id']])) }}">Kỳ #{{ $period['id'] }}</a> · {{ $period['due']->format('d/m/Y H:i') }} · {{ \App\Http\Controllers\Projects\ResearchStatisticsController::periodLabel($period) }}</li>
                    @empty
                        <li>Chưa có kỳ báo cáo phù hợp.</li>
                    @endforelse
                </ul>
            @endif
        </article>
    @empty
        <p class="portal-empty">Không có đề tài phù hợp với bộ lọc.</p>
    @endforelse
    {{ $rows->links() }}
@endsection
