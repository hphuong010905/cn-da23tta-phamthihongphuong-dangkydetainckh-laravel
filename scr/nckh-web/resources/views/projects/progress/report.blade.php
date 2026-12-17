<details class="space-y-2 rounded-lg bg-slate-50 p-3 text-sm" @if($loop->first) open @endif>
    <summary class="cursor-pointer font-semibold">Lượt {{ $report->attempt_number }} · {{ match($states[$report->id]) {
        'received' => 'Đã tiếp nhận', 'returned' => 'Đã trả lại', 'awaiting_staff' => 'Chờ cán bộ tiếp nhận',
        default => 'Chờ GVHD xem xét',
    } }}</summary>
    <p class="text-slate-600">Nộp {{ $report->submitted_at->format('d/m/Y H:i') }}</p>
    <p class="whitespace-pre-wrap break-words">{{ $report->summary }}</p>
    @if (! $member)
        @if ($report->uncompleted_explanation)<p class="whitespace-pre-wrap break-words">Giải trình · {{ $report->uncompleted_explanation }}</p>@endif
        @if ($report->proposals)<p class="whitespace-pre-wrap break-words">Kiến nghị · {{ $report->proposals }}</p>@endif
        <a class="block break-words font-medium text-blue-700" href="{{ route('progress.reports.download', [$project, $period, $report]) }}">Tải báo cáo · {{ $report->original_name }}</a>
        @foreach ($report->reviews as $review)
            <p class="whitespace-pre-wrap break-words">{{ $review->reviewer_role === 'lecturer' ? 'GVHD' : 'Cán bộ NCKH' }} · {{ match($review->outcome) { 'received' => 'Tiếp nhận', 'confirmed' => 'Xác nhận', default => 'Trả lại' } }} · {{ $review->feedback }}</p>
        @endforeach
    @endif
    <h3 class="font-semibold">Bản chụp mốc khi nộp</h3>
    <ul class="space-y-2">
        @foreach ($report->items as $item)
            @php($snapshot = $item->planned_work_snapshot)
            <li class="break-words">
                <strong>{{ $snapshot['sequence'] }}. {{ $snapshot['title'] }}</strong> · {{ $snapshot['start'] }} – {{ $snapshot['due'] }}
                <p class="whitespace-pre-wrap">{{ $snapshot['description'] }}</p>
                @if ($snapshot['expected_output'])<p class="whitespace-pre-wrap">Sản phẩm dự kiến · {{ $snapshot['expected_output'] }}</p>@endif
                <p>{{ \App\Services\Projects\ProjectProgress::MILESTONE_STATUSES[$item->execution_status] ?? $item->execution_status }}</p>
                @if ($item->achieved_output)<p class="whitespace-pre-wrap">{{ $item->achieved_output }}</p>@endif
                @if ($snapshot['difficulties'])<p class="whitespace-pre-wrap">Khó khăn · {{ $snapshot['difficulties'] }}</p>@endif
                @if ($snapshot['next_actions'])<p class="whitespace-pre-wrap">Việc tiếp theo · {{ $snapshot['next_actions'] }}</p>@endif
            </li>
        @endforeach
    </ul>
    @if ($loop->first && $execution && ! $period->cancelled_at)
        @if ($supervisor && $states[$report->id] === 'awaiting_lecturer')
            <x-projects.progress-review :action="route('progress.reports.review', [$project, $period, $report])" />
        @elseif ($staff && $states[$report->id] === 'awaiting_staff')
            <x-projects.progress-review :action="route('progress.reports.review', [$project, $period, $report])" label="Tiếp nhận báo cáo" />
        @endif
    @endif
</details>
