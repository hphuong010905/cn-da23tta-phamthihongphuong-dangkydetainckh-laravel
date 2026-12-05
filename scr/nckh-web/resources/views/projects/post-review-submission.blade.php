<article class="rounded-xl border border-slate-200 bg-white p-4 text-sm">
    <h4 class="font-semibold text-slate-900">Vòng {{ $submission->request->round_number }} · Lượt {{ $submission->attempt_number }} · Yêu cầu v{{ $submission->request->revision_number }}</h4>
    <p class="mt-1 text-slate-600">Nộp lúc {{ $submission->submitted_at->format('d/m/Y H:i') }}
        @if ($staff) · {{ $submission->submittedBy->name }} @endif
    </p>
    <p class="mt-2 break-all"><a class="font-medium text-blue-700 hover:underline" href="{{ route($staff ? 'school-staff.projects.documents.download' : 'student.projects.documents.download', [$project, $submission->document]) }}">{{ $submission->document->original_name }}</a>
        · Tệp v{{ $submission->document->version_number }}</p>

    @if ($submission->document->content)
        <details class="mt-3 rounded-lg bg-slate-50 p-3" @if ($openContent ?? false) open @endif>
            <summary class="cursor-pointer font-medium text-slate-800">Nội dung khai báo thuyết minh</summary>
            <dl class="mt-3 space-y-2">
                @foreach (['declared_title' => 'Tên đề tài', 'research_field' => 'Lĩnh vực nghiên cứu', 'objectives' => 'Mục tiêu', 'research_methods' => 'Phương pháp nghiên cứu', 'expected_products' => 'Sản phẩm dự kiến'] as $field => $label)
                    <div>
                        <dt class="font-medium text-slate-700">{{ $label }}</dt>
                        <dd class="whitespace-pre-wrap break-words text-slate-800">{{ $submission->document->content->$field }}</dd>
                    </div>
                @endforeach
            </dl>
        </details>
    @endif

    @if ($submission->inspection)
        <p class="mt-3 font-medium text-slate-900">{{ $submission->inspection->outcome?->label() ?? 'Đã lưu kết quả kiểm tra trước đây' }}</p>
        <p class="text-slate-600">{{ $submission->inspection->checked_at->format('d/m/Y H:i') }}
            @if ($staff) · {{ $submission->inspection->checkedBy->name }} @endif
            @if ($submission->inspection->content_matches_file !== null)
                · {{ $submission->inspection->content_matches_file ? 'Nội dung khớp tệp' : 'Nội dung không khớp tệp' }}
            @endif
        </p>
        @if ($submission->inspection->discrepancy_note)<p class="mt-2 whitespace-pre-wrap break-words">{{ $submission->inspection->discrepancy_note }}</p>@endif
        @if ($staff && $submission->inspection->internal_note)
            <p class="mt-2 whitespace-pre-wrap break-words text-slate-600">Ghi chú nội bộ: {{ $submission->inspection->internal_note }}</p>
        @endif
    @else
        <p class="mt-3 text-slate-700">{{ $pendingLabel ?? 'Chờ cán bộ kiểm tra' }}</p>
    @endif
</article>
