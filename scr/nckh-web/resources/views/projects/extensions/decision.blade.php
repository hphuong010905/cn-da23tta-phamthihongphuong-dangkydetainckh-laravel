<article class="space-y-2 rounded-xl border border-slate-200 p-3">
    <h3 class="font-semibold">Phiên bản {{ $decision->version_number }} · {{ $decision->outcome === 'approved' ? 'Chấp thuận' : 'Không chấp thuận' }}</h3>
    <p class="break-words">{{ $decision->decided_on->format('d/m/Y') }} · {{ $decision->source_reference }}</p>
    @if ($decision->approved_due_on)<p>Hạn được duyệt {{ $decision->approved_due_on->format('d/m/Y') }}</p>@endif
    @if ($decision->student_feedback)<p class="whitespace-pre-wrap break-words">{{ $decision->student_feedback }}</p>@endif
    @if ($staff)
        <p class="break-words">Ghi nhận {{ $decision->recorded_at->format('d/m/Y H:i') }} · {{ $decision->recorder?->name }}</p>
        @if ($decision->exception_reason)<p class="whitespace-pre-wrap break-words">Căn cứ ngoại lệ · {{ $decision->exception_reason }}</p>@endif
    @endif
    @if ($decision->published_at)
        <p class="break-words">Công bố {{ $decision->published_at->format('d/m/Y H:i') }} @if($staff) · {{ $decision->publisher?->name }} @endif</p>
    @else
        <p class="text-amber-800">Nội bộ · Chưa công bố</p>
    @endif
    @if ($decision->original_name)
        <a class="inline-block break-words font-semibold text-blue-700 hover:underline" href="{{ route('extensions.download.decision', [$project, $application, $decision]) }}">Tải quyết định · {{ $decision->original_name }}</a>
    @endif
    @if ($staff && $running && $isLatestApplication && $loop->first && ! $decision->published_at)
        <form method="POST" action="{{ route('extensions.publish', [$project, $application, $decision]) }}" class="space-y-2 border-t border-slate-200 pt-2">
            @csrf
            <label class="flex items-start gap-2"><input name="confirm_release" value="1" type="checkbox" required class="mt-1"> Tôi xác nhận đúng văn bản và nội dung được phép công bố.</label>
            @if ($application->decisions->skip(1)->contains(fn ($previous) => $previous->published_at && $previous->approved_due_on))
                <label class="flex items-start gap-2"><input name="confirm_deadline_change" value="1" type="checkbox" class="mt-1"> Tôi xác nhận thay đổi hạn theo văn bản hiệu chỉnh nếu hạn khác hiện hành.</label>
            @endif
            <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Công bố quyết định</button>
        </form>
    @endif
</article>
