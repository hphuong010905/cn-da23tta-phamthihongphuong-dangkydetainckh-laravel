<details class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 sm:p-5" @if($loop->first) open @endif>
    <summary class="cursor-pointer font-semibold">Đơn {{ $application->request_number }} ·
        {{ $application->decisions->first()?->published_at ? 'Đã công bố quyết định' : ($application->supervisor_reviewed_at ? 'Chờ công bố' : 'Chờ GVHD xem xét') }}
    </summary>
    <div class="space-y-2 text-sm">
        <p class="break-words">Hợp đồng {{ $application->contract?->contract_number ?? '—' }} · Nộp {{ $application->submitted_at->format('d/m/Y H:i') }}</p>
        <p>Hạn trước {{ $application->previous_due_on->format('d/m/Y') }} · Đề nghị đến {{ $application->requested_due_on->format('d/m/Y') }}</p>
        <p class="whitespace-pre-wrap break-words">Đã thực hiện · {{ $application->completed_work }}</p>
        <p class="whitespace-pre-wrap break-words">Còn lại · {{ $application->remaining_work }}</p>
        <p class="whitespace-pre-wrap break-words">Lý do · {{ $application->reason }}</p>
        <a class="inline-block break-words font-semibold text-blue-700 hover:underline" href="{{ route('extensions.download.application', [$project, $application]) }}">Tải đơn · {{ $application->original_name }}</a>
        @if ($application->supervisor_reviewed_at)
            <div class="space-y-1 rounded-lg bg-slate-100 p-3">
                <p class="break-words font-medium">GVHD {{ $application->supervisor?->name }} · {{ $application->supervisor_review_outcome === 'confirmed' ? 'Xác nhận' : 'Nhận xét' }} · {{ $application->supervisor_reviewed_at->format('d/m/Y H:i') }}</p>
                @if ($application->supervisor_feedback)<p class="whitespace-pre-wrap break-words">{{ $application->supervisor_feedback }}</p>@endif
            </div>
        @elseif ($supervisor && $running && $loop->first)
            <form method="POST" action="{{ route('extensions.review', [$project, $application]) }}" class="space-y-2 rounded-lg bg-slate-50 p-3">
                @csrf
                <x-projects.extension-note name="feedback" label="Nhận xét của GVHD" />
                <div class="flex flex-wrap gap-2">
                    <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white" name="outcome" value="confirmed">Xác nhận đơn</button>
                    <button class="rounded-lg border border-blue-200 px-3 py-2 font-semibold text-blue-700" name="outcome" value="commented">Gửi nhận xét</button>
                </div>
            </form>
        @endif

        @if ($staff && $running && $loop->first && $application->supervisor_reviewed_at)
            @include('projects.extensions.record')
        @endif
        @php($isLatestApplication = $loop->first)
        @foreach ($application->decisions as $decision)
            @include('projects.extensions.decision')
        @endforeach
    </div>
</details>
