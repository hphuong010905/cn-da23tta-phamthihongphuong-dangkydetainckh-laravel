<article class="space-y-2 rounded-lg border border-slate-200 p-3 text-sm">
    <h3 class="font-semibold">Kết quả v{{ $result->version_number }} · {{ $result->result === 'passed' ? 'Đạt' : 'Không đạt' }}</h3>
    <p>Ngày nghiệm thu {{ $result->evaluated_on->format('d/m/Y') }}
        @if($result->classification) · {{ $result->classification }} @endif
        @if($result->average_score !== null) · Điểm {{ $result->average_score }} @endif
        @if($result->vote_count !== null) · Phiếu {{ $result->vote_count }} @endif
    </p>
    <p class="whitespace-pre-wrap break-words">{{ $result->conclusion }}</p>
    @if ($result->feedback)<p class="whitespace-pre-wrap break-words">{{ $result->feedback }}</p>@endif
    @if ($result->finalization_due_at)<p>Hạn hoàn thiện {{ $result->finalization_due_at->format('d/m/Y H:i') }}</p>@endif
    <p>{{ $result->publication ? 'Công bố '.$result->publication->published_at->format('d/m/Y H:i') : ($result->isEditableDraft() ? 'Nội bộ · Chờ công bố' : 'Bản lưu cũ · Chỉ xem') }}</p>
    @if ($staff)
        <p class="whitespace-pre-wrap break-words">{{ $result->source_reference }} {{ $result->correction_reason }}</p>
        @foreach ($result->attachments->where('status', 'active') as $attachment)
            <a class="block break-words font-semibold text-blue-700" href="{{ route('acceptance.download-evidence', [$project, $application, $result, $attachment]) }}">Tải chứng cứ · {{ $attachment->original_name }}</a>
        @endforeach
        @if (! $project->closed_at && $result->id === $current?->id && $result->isEditableDraft())
            <form method="POST" action="{{ route('acceptance.publish', [$project, $application, $result]) }}" class="space-y-2">
                @csrf
                <label class="flex items-start gap-2"><input type="checkbox" name="confirm_publication" value="1" required class="mt-1"> Tôi đã kiểm tra và xác nhận công bố kết quả chính thức. Sau khi công bố, kết quả sẽ bị khóa và chỉ được xem.</label>
                <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Công bố kết quả</button>
            </form>
        @endif
    @endif
</article>
