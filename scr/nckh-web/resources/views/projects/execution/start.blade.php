<form action="{{ route('execution.start', $project) }}" method="POST" class="mt-3 max-w-3xl space-y-3">
    @csrf
    <input type="hidden" name="assignment_link_id" value="{{ $assignment->id }}">
    <input type="hidden" name="contract_id" value="{{ $currentContract->id }}">
    <input type="hidden" name="review_result_id" value="{{ $basis['result']->id }}">
    <p class="text-sm text-slate-600">Chọn ngày theo căn cứ hợp lệ. Nếu hai văn bản ghi khác ngày, hoặc cả hai chưa ghi ngày, hãy ghi rõ căn cứ và lý do.</p>
    <div class="grid gap-3 sm:grid-cols-2">
        <x-projects.execution-input name="execution_started_on" label="Ngày bắt đầu thực hiện" type="date" required />
        <x-projects.execution-input name="current_due_on" label="Hạn thực hiện" type="date" required />
    </div>
    <label class="block text-sm font-medium">
        Lý do và căn cứ chọn ngày
        <textarea name="reason" rows="3" maxlength="4000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">{{ is_string(old('reason')) ? old('reason') : '' }}</textarea>
    </label>
    <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Xác nhận cho phép thực hiện</button>
</form>
