<div class="space-y-2 text-sm">
    @if ($application->id === $latest?->id && $basis?->reason)<p>Hạn theo hồ sơ lúc nộp · {{ $basis->reason }}</p>@endif
    <p class="whitespace-pre-wrap break-words">{{ $application->completion_summary }}</p>
    <p class="whitespace-pre-wrap break-words">Sản phẩm · {{ $application->products_summary }}</p>
    @foreach ($application->documents->whereNull('finalization_submission_event_id') as $document)
        <a class="block break-words font-medium text-blue-700" href="{{ route('acceptance.download-document', [$project, $application, $document]) }}">{{ $document->title }} · {{ $document->original_name }}</a>
    @endforeach
    @if ($application->supervisor_reviewed_at)
        <p class="whitespace-pre-wrap break-words">GVHD {{ $application->supervisor_review_outcome === 'confirmed' ? 'đã xác nhận' : 'đã trả lại' }} · {{ $application->supervisor_feedback }}</p>
    @endif
    @if ($application->inspected_at)
        <p class="whitespace-pre-wrap break-words">Cán bộ {{ $application->inspection_outcome === 'received' ? 'đã tiếp nhận' : 'đã trả lại' }} · {{ $application->inspection_feedback }}</p>
    @endif
    @if ($application->id === $latest?->id && ! $project->closed_at)
        @if ($supervisor && ! $application->supervisor_reviewed_at)
            <x-projects.progress-review :action="route('acceptance.review', [$project, $application])" label="Xác nhận chuyên môn" />
        @elseif ($staff && $application->supervisor_review_outcome === 'confirmed' && ! $application->inspected_at)
            <x-projects.progress-review :action="route('acceptance.inspect', [$project, $application])" label="Tiếp nhận hồ sơ" />
        @endif
    @endif
    @foreach ($application->schedules as $schedule)
        <p class="break-words">Lịch v{{ $schedule->version_number }} · {{ match($schedule->event_type) {
            'cancelled' => 'Đã hủy', 'rescheduled' => 'Điều chỉnh', default => 'Đã ghi nhận',
        } }} · {{ $schedule->scheduled_at?->format('d/m/Y H:i') }} {{ $schedule->location }} {{ $schedule->reason }}</p>
    @endforeach
    @if ($staff && ! $project->closed_at && $application->id === $latest?->id && $application->inspection_outcome === 'received')
        @include('projects.acceptance.staff-application')
    @endif
</div>
