<details class="rounded-lg border border-slate-200 p-3" @if(old('expected_version') !== null) open @endif>
    <summary class="cursor-pointer font-semibold text-blue-700">{{ $application->decisions->isEmpty() ? 'Ghi nhận quyết định' : 'Ghi nhận phiên bản hiệu chỉnh' }}</summary>
    <p class="mt-2 text-slate-700">{{ \App\Services\Projects\ProjectExtensions::REFERENCE }}</p>
    <p class="mt-1 text-amber-900">Mốc sáu tháng tính từ hạn trên đơn là {{ $application->previous_due_on->copy()->addMonthsNoOverflow(6)->format('d/m/Y') }}.
        @if ($warnForDecision) Đề tài đã được chấp thuận theo đơn khác. @endif
    </p>
    <form method="POST" enctype="multipart/form-data" action="{{ route('extensions.record', [$project, $application]) }}" class="mt-3 space-y-3">
        @csrf
        <input type="hidden" name="expected_version" value="{{ $application->decisions->first()?->version_number ?? 0 }}">
        <label class="block font-medium">Kết quả theo văn bản
            <select name="outcome" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="approved" @selected(old('outcome') === 'approved')>Chấp thuận</option>
                <option value="rejected" @selected(old('outcome') === 'rejected')>Không chấp thuận</option>
            </select>
        </label>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-projects.execution-input type="date" name="decided_on" label="Ngày quyết định" required />
            <x-projects.execution-input type="date" name="approved_due_on" label="Hạn được duyệt nếu chấp thuận" />
        </div>
        <x-projects.execution-input name="source_reference" label="Số hoặc căn cứ văn bản và thẩm quyền" maxlength="255" required />
        <x-projects.extension-note name="student_feedback" label="Phản hồi và lý do hiệu chỉnh nếu có" />
        <x-projects.extension-note name="exception_reason" label="Lý do ngoại lệ khi vượt mốc tham chiếu" />
        <x-projects.execution-input type="file" name="file" label="Tệp quyết định nếu có (PDF/DOCX)" accept=".pdf,.docx" />
        <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Lưu quyết định</button>
    </form>
</details>
