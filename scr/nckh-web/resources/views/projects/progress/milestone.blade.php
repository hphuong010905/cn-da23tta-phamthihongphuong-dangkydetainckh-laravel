<div class="mt-3 space-y-2 rounded-lg bg-slate-50 p-3 text-sm">
    <h3 class="break-words font-semibold">{{ $milestone->sequence_number }}. {{ $milestone->title }}</h3>
    <p class="text-slate-600">{{ $milestone->planned_start_on->format('d/m/Y') }} – {{ $milestone->planned_due_on->format('d/m/Y') }}</p>
    <p class="whitespace-pre-wrap break-words">{{ $milestone->description }}</p>
    @if ($milestone->expected_output)
        <p class="whitespace-pre-wrap break-words">Sản phẩm dự kiến · {{ $milestone->expected_output }}</p>
    @endif
    @if ($principal && $execution && $plan->id === $active?->id)
        <details>
            <summary class="cursor-pointer font-semibold text-blue-700">Cập nhật mốc</summary>
            <form method="POST" action="{{ route('progress.updates.store', [$project, $milestone]) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                @csrf
                <label class="block font-medium">Tình trạng
                    <select name="reported_status" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2">
                        @foreach (\App\Services\Projects\ProjectProgress::MILESTONE_STATUSES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <x-projects.execution-input name="achieved_results" label="Kết quả đạt được" maxlength="5000" required />
                <x-projects.execution-input name="difficulties" label="Khó khăn" maxlength="5000" />
                <x-projects.execution-input name="next_actions" label="Việc tiếp theo" maxlength="5000" />
                <x-projects.execution-input type="file" name="file" label="Chứng cứ PDF/DOCX nếu có" accept=".pdf,.docx" />
                <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Lưu cập nhật mốc</button>
            </form>
        </details>
    @endif
    @foreach ($milestone->updates as $update)
        <div class="space-y-1 break-words border-t border-slate-200 pt-2">
            <p class="font-medium">{{ $update->reported_at->format('d/m/Y H:i') }} · {{ \App\Services\Projects\ProjectProgress::MILESTONE_STATUSES[$update->reported_status] ?? $update->reported_status }}</p>
            <p class="whitespace-pre-wrap">{{ $update->achieved_results }}</p>
            @if ($update->difficulties)<p class="whitespace-pre-wrap">Khó khăn · {{ $update->difficulties }}</p>@endif
            @if ($update->next_actions)<p class="whitespace-pre-wrap">Việc tiếp theo · {{ $update->next_actions }}</p>@endif
            @if (! $member && $update->original_name)
                <a class="font-medium text-blue-700" href="{{ route('progress.updates.download', [$project, $milestone, $update]) }}">Tải chứng cứ · {{ $update->original_name }}</a>
            @endif
            @if ($update->reviewed_at)
                <p class="whitespace-pre-wrap text-slate-700">{{ $update->review_outcome === 'confirmed' ? 'GVHD đã xác nhận' : 'GVHD đã trả lại' }} · {{ $update->supervisor_feedback }}</p>
            @elseif ($supervisor && $execution)
                <x-projects.progress-review :action="route('progress.updates.review', [$project, $milestone, $update])" />
            @endif
        </div>
    @endforeach
</div>
