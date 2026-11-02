<details class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-50">Lịch sử xử lý hồ sơ · {{ $project->statusHistories->count() }}</summary>
    <p class="mt-3 text-xs text-slate-600">Lịch sử được ghi nhận từ khi chức năng theo dõi trạng thái được đưa vào sử dụng.</p>
    <ol class="mt-3 space-y-3 text-sm">
        @forelse ($project->statusHistories as $history)
            <li class="border-l-2 border-blue-200 pl-3">
                <p class="font-medium text-slate-800">{{ \App\Enums\ProjectStatus::tryFrom($history->from_status ?? '')?->label() ?? 'Bắt đầu' }} → {{ \App\Enums\ProjectStatus::tryFrom($history->to_status)?->label() ?? $history->to_status }}</p>
                <p class="mt-1 text-xs text-slate-600">{{ $history->created_at->format('d/m/Y H:i') }} · {{ $history->changedBy->name }}</p>
                @if ($history->note)<p class="mt-1 whitespace-pre-wrap break-words text-slate-600">{{ $history->note }}</p>@endif
            </li>
        @empty
            <li class="text-slate-600">Chưa có lịch sử trạng thái từ khi tính năng được đưa vào sử dụng.</li>
        @endforelse
    </ol>
</details>

<details class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-50">Yêu cầu bổ sung và nộp lại · {{ $project->revisionRequests->count() }}</summary>
    <ol class="mt-3 space-y-3 text-sm">
        @forelse ($project->revisionRequests as $revision)
            <li class="rounded-xl bg-slate-50 p-3">
                <p class="whitespace-pre-wrap break-words text-slate-800">{{ $revision->note }}</p>
                <p class="mt-2 text-xs text-slate-600">{{ $revision->requested_at->format('d/m/Y H:i') }} · {{ $revision->requestedBy->name }}</p>
                <p class="mt-1 text-xs text-slate-600">{{ $revision->resolved_at ? 'Đã bổ sung lúc '.$revision->resolved_at->format('d/m/Y H:i') : 'Chưa bổ sung' }}</p>
            </li>
        @empty
            <li class="text-slate-600">Chưa có yêu cầu bổ sung.</li>
        @endforelse
    </ol>
</details>

<details class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-50">Lịch sử lập, đổi và hủy lịch · {{ $project->reviewScheduleEvents->count() }}</summary>
    <ol class="mt-3 space-y-3 text-sm">
        @forelse ($project->reviewScheduleEvents as $event)
            @php
                $isScheduled = $event->event_type === \App\Enums\ReviewScheduleEventType::Scheduled;
                $isRescheduled = $event->event_type === \App\Enums\ReviewScheduleEventType::Rescheduled;
            @endphp
            <li @class([
                'min-w-0 rounded-r-xl border-l-4 p-3 sm:p-4',
                'border-blue-600 bg-blue-50' => $isScheduled,
                'border-amber-600 bg-amber-50' => $isRescheduled,
                'border-red-600 bg-red-50' => ! $isScheduled && ! $isRescheduled,
            ])>
                <p @class([
                    'font-semibold',
                    'text-blue-900' => $isScheduled,
                    'text-amber-900' => $isRescheduled,
                    'text-red-900' => ! $isScheduled && ! $isRescheduled,
                ])>{{ $isScheduled ? 'Lập lịch thẩm định' : ($isRescheduled ? 'Thay đổi lịch thẩm định' : 'Hủy lịch thẩm định') }}</p>
                @if ($event->scheduled_at)
                    <p class="mt-1 break-words text-slate-800">{{ $isRescheduled ? 'Ngày giờ mới' : 'Ngày giờ' }}: {{ $event->scheduled_at->format('d/m/Y H:i') }}</p>
                    <p class="mt-1 break-words text-slate-800">{{ $isRescheduled ? 'Địa điểm mới' : 'Địa điểm' }}: {{ $event->location }}</p>
                @endif
                @if ($event->note)
                    <p class="mt-1 whitespace-pre-wrap break-words text-slate-800">{{ $isScheduled ? 'Ghi chú' : ($isRescheduled ? 'Lý do đổi lịch' : 'Lý do hủy lịch') }}: {{ $event->note }}</p>
                @endif
                <p class="mt-2 break-words text-xs text-slate-700">Cán bộ ghi nhận: {{ $event->recordedBy->name }} · {{ $event->created_at->format('d/m/Y H:i') }}</p>
            </li>
        @empty
            <li class="text-slate-600">Chưa có lịch sử lịch thẩm định.</li>
        @endforelse
    </ol>
</details>

<details class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-50">Lịch sử kết quả hội đồng · {{ $project->reviewResults->count() }}</summary>
    @include('school-staff.projects.partials.history-review-results')
</details>
