<form method="POST" enctype="multipart/form-data" action="{{ route('student.projects.post-review-submissions.store', [$project, $item]) }}" class="mt-3 space-y-3 rounded-xl border border-blue-200 bg-white p-4">
    @csrf
    <input type="hidden" name="expected_attempt" value="{{ $progress['used'] + 1 }}">
    <h3 class="font-semibold">Nộp thuyết minh hoàn thiện</h3>
    @foreach (['declared_title' => 'Tên đề tài', 'research_field' => 'Lĩnh vực nghiên cứu', 'objectives' => 'Mục tiêu', 'research_methods' => 'Phương pháp nghiên cứu', 'expected_products' => 'Sản phẩm dự kiến'] as $field => $label)
        @php
            $value = old($field, $progress['lastSubmission']?->document->content?->$field ?? ($field === 'declared_title' ? $project->title : ''));
            $value = is_string($value) ? $value : '';
        @endphp
        <label class="block font-medium text-slate-700">
            {{ $label }}
            @if (in_array($field, ['declared_title', 'research_field'], true))
                <input name="{{ $field }}" type="text" maxlength="255" required value="{{ $value }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
            @else
                <textarea name="{{ $field }}" rows="3" maxlength="10000" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">{{ $value }}</textarea>
            @endif
        </label>
        @error($field) <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
    @endforeach
    <x-site.product-form :enabled="$productsReady" :classifications="$progress['lastSubmission']?->document?->product_classifications ?? $project->documents->find($item->baseline_document_id)?->product_classifications ?? []" />
    <label class="block font-medium text-slate-700">Tệp thuyết minh PDF hoặc DOCX, tối đa 10 MiB
        <input name="proposal_file" type="file" accept=".pdf,.docx" required class="mt-1 block w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2">
    </label>
    @error('proposal_file') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
    <button type="submit" class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Gửi lượt nộp {{ $progress['used'] + 1 }}</button>
</form>
