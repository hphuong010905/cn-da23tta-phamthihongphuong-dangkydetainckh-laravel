@props(['stage', 'fallback' => null])

@php
    [$label, $colors] = match ($stage) {
        'registration' => ['Giai đoạn đăng ký', 'bg-slate-100 text-slate-700'],
        'post_review_completion' => ['Hoàn thiện sau xét duyệt', 'bg-amber-50 text-amber-900'],
        'ready_for_execution' => ['Chờ xác nhận thực hiện', 'bg-blue-50 text-blue-800'],
        'in_progress' => ['Đang thực hiện', 'bg-blue-50 text-blue-800'],
        'acceptance' => ['Đang nghiệm thu', 'bg-blue-50 text-blue-800'],
        'awaiting_finalization' => ['Chờ hoàn thiện sau nghiệm thu', 'bg-amber-50 text-amber-900'],
        'acceptance_failed' => ['Không đạt · Chờ xử lý có thẩm quyền', 'bg-red-50 text-red-800'],
        'completed' => ['Đã hoàn thành', 'bg-green-50 text-green-900'],
        'closed_unsuccessful' => ['Đã đóng do không đạt', 'bg-red-50 text-red-800'],
        'project_cancelled' => ['Đã hủy', 'bg-slate-100 text-slate-700'],
        'project_stopped' => ['Đã dừng', 'bg-slate-100 text-slate-700'],
        default => [$fallback, 'bg-slate-100 text-slate-700'],
    };
@endphp

@if ($label)
    <span {{ $attributes->class(['portal-pill', $colors]) }}>{{ $label }}</span>
@endif
