<details class="space-y-3 rounded-xl border border-slate-200 p-3" @if($loop->first) open @endif>
    <summary class="cursor-pointer font-semibold">{{ $period->period_name }} · {{ $period->cancelled_at ? 'Đã hủy' : ($period->published_at ? 'Đã công bố' : 'Chờ công bố') }}</summary>
    <p class="text-sm text-slate-700">{{ $period->period_start_on->format('d/m/Y') }} – {{ $period->period_end_on->format('d/m/Y') }} · Hạn {{ $period->due_at->format('d/m/Y H:i') }}</p>
    @if ($period->instructions)<p class="whitespace-pre-wrap break-words text-sm">{{ $period->instructions }}</p>@endif
    @if ($period->published_at)
        <p class="break-words text-sm">Công bố {{ $period->published_at->format('d/m/Y H:i') }} @if($staff && $period->publisher) · {{ $period->publisher->name }} @endif</p>
    @endif
    @if ($period->cancelled_at)
        <p class="whitespace-pre-wrap break-words text-sm">Hủy {{ $period->cancelled_at->format('d/m/Y H:i') }} @if($staff && $period->canceller) · {{ $period->canceller->name }} @endif · {{ $period->cancellation_reason }}</p>
    @elseif ($staff && $execution)
        @if (! $period->published_at && ! $period->due_at->isPast())
            <form method="POST" action="{{ route('progress.periods.publish', [$project, $period]) }}">
                @csrf
                <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Công bố kỳ</button>
            </form>
        @endif
        <details class="text-sm">
            <summary class="cursor-pointer font-semibold text-amber-800">Hủy kỳ báo cáo</summary>
            <form method="POST" action="{{ route('progress.periods.cancel', [$project, $period]) }}" class="mt-2 space-y-2">
                @csrf
                <x-projects.execution-input name="reason" label="Lý do hủy" maxlength="5000" required />
                <button class="rounded-lg border border-amber-400 px-3 py-2 font-semibold text-amber-900">Xác nhận hủy kỳ</button>
            </form>
        </details>
    @endif
    @if ($openPeriods[$period->id])
        <details class="rounded-lg bg-slate-50 p-3 text-sm">
            <summary class="cursor-pointer font-semibold text-blue-700">Nộp báo cáo tiến độ</summary>
            <form method="POST" action="{{ route('progress.reports.store', [$project, $period]) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                @csrf
                <input type="hidden" name="plan_id" value="{{ $active->id }}">
                <input type="hidden" name="previous_report_id" value="{{ $period->reports->first()?->id ?? 0 }}">
                <p class="text-slate-600">Báo cáo lưu bản chụp các mốc của đợt kế hoạch {{ $active->sequence_number }}.</p>
                <x-projects.execution-input name="summary" label="Tóm tắt kết quả" maxlength="5000" required />
                <x-projects.execution-input name="uncompleted_explanation" label="Giải trình phần chưa hoàn thành" maxlength="5000" />
                <x-projects.execution-input name="proposals" label="Kiến nghị nếu có" maxlength="5000" />
                <x-projects.execution-input name="file" label="Tệp báo cáo PDF/DOCX" type="file" accept=".pdf,.docx" required />
                <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Gửi báo cáo</button>
            </form>
        </details>
    @endif
    @foreach ($period->reports as $report)
        @include('projects.progress.report')
    @endforeach
</details>
