<section class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
    <h2 class="font-semibold">Hoàn thiện sau nghiệm thu</h2>
    @if ($finalOpen)
        <form method="POST" enctype="multipart/form-data" action="{{ route('acceptance.submit-final', $project) }}" class="space-y-2">
            @csrf
            <input type="hidden" name="result_id" value="{{ $current->id }}">
            <input type="hidden" name="previous_submission_id" value="{{ $previousFinal?->id ?? 0 }}">
            @include('projects.acceptance.files')
            <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Nộp báo cáo và sản phẩm cuối</button>
        </form>
    @endif
    @foreach ($submissionHistory as $submission)
        <article class="space-y-2 rounded-lg bg-slate-50 p-3 text-sm">
            <h3 class="font-semibold">Đợt hoàn thiện {{ $submission->sequence_number }} · Kết quả #{{ $submission->acceptance_result_id }}</h3>
            @foreach ($applications as $application)
                @foreach ($application->documents->where('finalization_submission_event_id', $submission->id) as $document)
                    <a class="block break-words font-semibold text-blue-700" href="{{ route('acceptance.download-document', [$project, $application, $document]) }}">{{ $document->title }} · {{ $document->original_name }}</a>
                @endforeach
            @endforeach
            @if ($submission->planReview)
                <p class="whitespace-pre-wrap break-words">{{ $submission->planReview->event_type === 'acceptance_finalization_accepted' ? 'Đã xác nhận đầy đủ' : 'Đã trả lại' }} · {{ $submission->planReview->reason }}</p>
            @elseif (! $current?->publication || $submission->acceptance_result_id !== $current->id)
                <p class="text-amber-900">Căn cứ kết quả không còn hiệu lực xử lý.</p>
            @elseif ($staff && ! $project->closed_at && $project->lifecycle_stage === 'awaiting_finalization')
                <x-projects.progress-review :action="route('acceptance.review-final', [$project, $submission])" label="Xác nhận đầy đủ và kết thúc" />
            @endif
        </article>
    @endforeach
</section>
