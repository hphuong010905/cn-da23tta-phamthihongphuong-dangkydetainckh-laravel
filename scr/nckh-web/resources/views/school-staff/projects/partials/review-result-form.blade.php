@php
    $correcting = $latestResult !== null;
    $formId = $correcting ? 'correct-review-result' : 'store-review-result';
@endphp
<form method="POST" action="{{ $correcting ? route('school-staff.projects.review-results.correct', $project) : route('school-staff.projects.review-results.store', $project) }}" class="mt-4 grid gap-4">
    @csrf
    <input type="hidden" name="ui_form" value="{{ $correcting ? 'result-correct' : 'result-create' }}">
    <input type="hidden" name="expected_version" value="{{ $openForm === ($correcting ? 'result-correct' : 'result-create') ? old('expected_version', $latestResult?->version_number ?? 0) : ($latestResult?->version_number ?? 0) }}">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $formId }}-reviewed-on" class="block text-sm font-semibold text-slate-700">Ngày đánh giá</label>
            <input id="{{ $formId }}-reviewed-on" name="reviewed_on" type="date" max="{{ now()->toDateString() }}" value="{{ old('reviewed_on', $latestResult?->reviewed_on?->format('Y-m-d')) }}" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
            @error('reviewed_on') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="{{ $formId }}-outcome" class="block text-sm font-semibold text-slate-700">Kết quả hội đồng</label>
            <select id="{{ $formId }}-outcome" name="outcome" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                <option value="">Chọn kết quả</option>
                @foreach (\App\Enums\ReviewOutcome::cases() as $outcome)
                    <option value="{{ $outcome->value }}" @selected(old('outcome', $latestResult?->outcome?->value) === $outcome->value)>{{ $outcome->label() }}</option>
                @endforeach
            </select>
            @error('outcome') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>
    <div>
        <label for="{{ $formId }}-conclusion" class="block text-sm font-semibold text-slate-700">Kết luận gửi sinh viên</label>
        <p class="mt-1 text-xs text-slate-600">Nội dung này sẽ hiển thị cho sinh viên khi kết quả được công bố.</p>
        <textarea id="{{ $formId }}-conclusion" name="conclusion" rows="4" maxlength="10000" required class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('conclusion', $latestResult?->conclusion) }}</textarea>
        @error('conclusion') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="{{ $formId }}-recommendation" class="block text-sm font-semibold text-slate-700">Nhận xét/đề nghị gửi sinh viên (tùy chọn)</label>
        <p class="mt-1 text-xs text-slate-600">Nội dung này sẽ hiển thị khi kết quả được công bố; chưa tạo yêu cầu nộp lại thuyết minh.</p>
        <textarea id="{{ $formId }}-recommendation" name="recommendation_note" rows="3" maxlength="5000" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('recommendation_note', $latestResult?->recommendation_note) }}</textarea>
        @error('recommendation_note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="{{ $formId }}-source" class="block text-sm font-semibold text-slate-700">Tham chiếu căn cứ kết quả (nội bộ)</label>
        <input id="{{ $formId }}-source" name="source_reference" type="text" maxlength="500" value="{{ old('source_reference', $latestResult?->source_reference) }}" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
        @error('source_reference') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="{{ $formId }}-document" class="block text-sm font-semibold text-slate-700">Tệp thuyết minh được đánh giá (tùy chọn)</label>
        <select id="{{ $formId }}-document" name="reviewed_document_id" class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
            <option value="">Chưa xác định phiên bản</option>
            @foreach ($project->documents as $document)
                <option value="{{ $document->id }}" @selected((string) old('reviewed_document_id', $latestResult?->reviewed_document_id) === (string) $document->id)>Phiên bản {{ $document->version_number }} · {{ $document->original_name }}</option>
            @endforeach
        </select>
        @error('reviewed_document_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    @if ($correcting)
        <div>
            <label for="{{ $formId }}-reason" class="block text-sm font-semibold text-slate-700">Lý do hiệu chỉnh (nội bộ)</label>
            <textarea id="{{ $formId }}-reason" name="correction_reason" rows="3" maxlength="5000" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('correction_reason') }}</textarea>
            @error('correction_reason') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    @endif
    <div>
        <label class="flex items-start gap-3 text-sm font-medium text-slate-800">
            <input type="checkbox" name="meeting_completed_confirmation" value="1" @checked(old('meeting_completed_confirmation')) required class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-600">
            <span>Hội đồng đã hoàn thành việc đánh giá và kết quả được nhập dựa trên tài liệu xét duyệt hợp lệ.</span>
        </label>
        @error('meeting_completed_confirmation') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <button type="submit" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">{{ $correcting ? 'Lưu hiệu chỉnh nội bộ' : 'Ghi kết quả nội bộ' }}</button>
    </div>
</form>
