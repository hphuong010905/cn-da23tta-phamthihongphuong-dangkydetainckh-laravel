<details class="rounded-xl bg-slate-50 p-3">
    <summary class="cursor-pointer text-sm font-semibold text-blue-700">{{ $draft ? 'Chỉnh sửa hợp đồng nội bộ' : 'Ghi nhận hợp đồng' }}</summary>
    <form method="POST" action="{{ $draft ? route('execution.contracts.update', [$project, $draft]) : route('execution.contracts.store', $project) }}"
        enctype="multipart/form-data" class="mt-3 grid gap-3 sm:grid-cols-2">
        @csrf
        @if ($draft)
            @method('PATCH')
        @else
            <input type="hidden" name="assignment_link_id" value="{{ $assignment->id }}">
        @endif
        <x-projects.execution-input name="contract_number" :value="$draft?->contract_number" label="Số hợp đồng" maxlength="100" required />
        <x-projects.execution-input name="signed_on" :value="$draft?->signed_on?->toDateString()" label="Ngày ký" type="date" required />
        <x-projects.execution-input name="contract_title" :value="$draft?->contract_title" label="Tên hợp đồng" maxlength="255" required class="sm:col-span-2" />
        <x-projects.execution-input name="research_start_on" :value="$draft?->research_start_on?->toDateString()" label="Ngày bắt đầu nếu có" type="date" />
        <x-projects.execution-input name="research_due_on" :value="$draft?->research_due_on?->toDateString()" label="Hạn thực hiện nếu có" type="date" />
        @if ($draft)
            <p class="break-words text-sm text-slate-600 sm:col-span-2">Tệp hợp đồng đã lưu · {{ $draft->original_name }}</p>
        @else
            <x-projects.execution-input name="file" label="Tệp hợp đồng (PDF hoặc DOCX, tối đa 10 MiB)" type="file" accept=".pdf,.docx" required class="sm:col-span-2" />
        @endif
        <div><button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Lưu hợp đồng</button></div>
    </form>
</details>
