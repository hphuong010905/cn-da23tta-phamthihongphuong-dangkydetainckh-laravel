@php($lastSchedule = $application->schedules->sortByDesc('version_number')->first())
@if (! $council)
    <details class="rounded-lg bg-slate-50 p-3">
        <summary class="cursor-pointer font-semibold">Ghi nhận quyết định hội đồng</summary>
        <form class="mt-2 space-y-2" method="POST" enctype="multipart/form-data" action="{{ route('acceptance.council', [$project, $application]) }}">
            @csrf
            @include('projects.acceptance.decision-fields')
            <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Lưu quyết định hội đồng</button>
        </form>
    </details>
@else
    <a class="break-words font-semibold text-blue-700" href="{{ route('acceptance.download-authority', [$project, $council->decision_link_id]) }}">Quyết định hội đồng · {{ $council->authorityDecision?->decision?->decision_number }}</a>
    @if (! $current)
        <details class="rounded-lg bg-slate-50 p-3">
            <summary class="cursor-pointer font-semibold">Ghi nhận hoặc cập nhật lịch</summary>
            <form class="mt-2 space-y-2" method="POST" action="{{ route('acceptance.schedule', [$project, $application]) }}">
                @csrf
                <input type="hidden" name="expected_version" value="{{ $lastSchedule?->version_number ?? 0 }}">
                <label class="block font-medium">Thao tác
                    <select name="operation" class="mt-1 w-full rounded-lg border border-slate-300 p-2">
                        @if (! $lastSchedule || $lastSchedule->event_type === 'cancelled')
                            <option value="scheduled">Ghi lịch</option>
                        @else
                            <option value="rescheduled">Điều chỉnh lịch</option>
                            <option value="cancelled">Hủy lịch</option>
                        @endif
                    </select>
                </label>
                <x-projects.execution-input type="datetime-local" name="scheduled_at" label="Thời gian nếu ghi hoặc đổi lịch" />
                <x-projects.execution-input name="location" label="Địa điểm nếu ghi hoặc đổi lịch" maxlength="255" />
                <x-projects.extension-note name="reason" label="Lý do khi đổi hoặc hủy" />
                <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Lưu phiên bản lịch</button>
            </form>
        </details>
    @endif
    @if ((! $current || $current->isEditableDraft()) && $lastSchedule?->scheduled_at && $lastSchedule->event_type !== 'cancelled' && ! $lastSchedule->scheduled_at->isFuture())
        <details class="rounded-lg bg-slate-50 p-3">
            <summary class="cursor-pointer font-semibold">{{ $current ? 'Chỉnh sửa kết quả chưa công bố' : 'Ghi nhận kết quả hội đồng' }}</summary>
            <form class="mt-2 space-y-2" method="POST" enctype="multipart/form-data" action="{{ $current ? route('acceptance.update-result', [$project, $application, $current]) : route('acceptance.record-result', [$project, $application]) }}">
                @csrf
                <input type="hidden" name="expected_version" value="{{ $current?->version_number ?? 0 }}">
                @if ($current) @method('PATCH') @endif
                <input type="hidden" name="schedule_id" value="{{ $lastSchedule->id }}">
                <label class="block font-medium">Kết quả theo văn bản
                    <select name="result" class="mt-1 w-full rounded-lg border border-slate-300 p-2">
                        <option value="passed" @selected(old('result', $current?->result) === 'passed')>Đạt</option>
                        <option value="failed" @selected(old('result', $current?->result) === 'failed')>Không đạt</option>
                    </select>
                </label>
                <div class="grid gap-2 sm:grid-cols-2">
                    <x-projects.execution-input type="date" name="evaluated_on" :value="$current?->evaluated_on?->format('Y-m-d')" label="Ngày nghiệm thu" required />
                    <x-projects.execution-input name="classification" :value="$current?->classification" label="Xếp loại theo văn bản nếu có" maxlength="30" />
                    <x-projects.execution-input type="number" name="average_score" :value="$current?->average_score" label="Điểm theo văn bản nếu có" step=".01" />
                    <x-projects.execution-input type="number" name="vote_count" :value="$current?->vote_count" label="Số phiếu theo văn bản nếu có" />
                </div>
                <x-projects.extension-note name="conclusion" :value="$current?->conclusion" label="Kết luận hội đồng" required />
                <x-projects.extension-note name="feedback" :value="$current?->feedback" label="Phản hồi được phép công bố nếu có" />
                <x-projects.execution-input name="source_reference" :value="$current?->source_reference" label="Số hoặc căn cứ văn bản chính thức" maxlength="255" required />
                <x-projects.execution-input type="datetime-local" name="finalization_due_at" :value="$current?->finalization_due_at?->format('Y-m-d\TH:i')" label="Hạn hoàn thiện nếu Đạt và đã có căn cứ" />
                <x-projects.execution-input type="file" name="evidence" label="{{ $current ? 'Bổ sung chứng cứ (PDF/DOCX)' : 'Chứng cứ hội đồng (PDF/DOCX)' }}" :required="$current === null" />
                <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Lưu kết quả</button>
            </form>
        </details>
    @endif
@endif
