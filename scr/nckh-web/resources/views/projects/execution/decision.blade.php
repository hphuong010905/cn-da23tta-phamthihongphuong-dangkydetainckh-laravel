@extends('layouts.portal')

@section('title', $decision ? 'Chỉnh sửa quyết định nội bộ' : 'Ghi nhận quyết định giao nhiệm vụ')

@section('content')
    <div class="mx-auto max-w-4xl">
        <a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ $selected ? route('execution.show', $selected) : route('school-staff.projects.index') }}">← Quay lại hồ sơ</a>
        <h1 class="my-4 text-2xl font-bold">{{ $decision ? 'Chỉnh sửa quyết định nội bộ' : 'Ghi nhận quyết định giao nhiệm vụ' }}</h1>
        <x-projects.execution-errors />
        <form method="POST" action="{{ $updateUrl ?? route('execution.decisions.store') }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-7">
            @csrf
            @if ($decision) @method('PATCH') @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-projects.execution-input name="decision_number" :value="$decision?->decision_number" label="Số, ký hiệu quyết định" maxlength="100" required />
                <x-projects.execution-input name="issuing_authority" :value="$decision?->issuing_authority" label="Cơ quan ban hành" maxlength="255" required />
                <x-projects.execution-input name="issued_on" :value="$decision?->issued_on?->toDateString()" label="Ngày ban hành" type="date" required />
                <x-projects.execution-input name="effective_on" :value="$decision?->effective_on?->toDateString()" label="Ngày có hiệu lực nếu văn bản ghi riêng" type="date" />
                <x-projects.execution-input name="subject" :value="$decision?->subject" label="Trích yếu" maxlength="255" required class="sm:col-span-2" />
                @if ($decision)
                    <p class="break-words text-sm text-slate-600 sm:col-span-2">Tệp quyết định đã lưu · {{ $decision->original_name }}</p>
                @else
                    <x-projects.execution-input name="file" label="Tệp quyết định (PDF hoặc DOCX, tối đa 10 MiB)" type="file" accept=".pdf,.docx" required class="sm:col-span-2" />
                @endif
            </div>
            <fieldset class="space-y-3">
                <legend class="font-semibold">Đề tài áp dụng</legend>
                <p class="text-sm text-slate-600">{{ $decision ? 'Cập nhật ngày theo văn bản cho các đề tài đã liên kết.' : 'Chọn một hoặc nhiều đề tài. Hệ thống kiểm tra căn cứ và ghi nhận ngày theo từng đề tài.' }}</p>
                @php
                    $oldProjects = collect(is_array(old('project_ids')) ? old('project_ids') : [$selected])
                        ->filter(fn ($id) => is_int($id) || is_string($id))->map(fn ($id) => (string) $id);
                @endphp
                <div class="max-h-96 space-y-2 overflow-y-auto rounded-xl border border-slate-200 p-2">
                    @forelse ($projects as $candidate)
                        <div class="rounded-lg bg-slate-50 p-3">
                            @if ($decision)
                                <p class="mb-2 break-words text-sm font-medium">#{{ $candidate->id }} · {{ $candidate->title }}</p>
                            @else
                                <label class="flex min-h-10 cursor-pointer items-start gap-3 text-sm">
                                    <input class="mt-1" name="project_ids[]" type="checkbox" value="{{ $candidate->id }}" @checked($oldProjects->containsStrict((string) $candidate->id))>
                                    <span class="min-w-0 break-words">#{{ $candidate->id }} · {{ $candidate->title }}</span>
                                </label>
                            @endif
                            <details class="ml-6 text-sm">
                                <summary class="cursor-pointer font-medium text-blue-700">Ngày theo văn bản của đề tài này</summary>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    <x-projects.execution-input name="dates[{{ $candidate->id }}][assigned_start_on]" old-key="dates.{{ $candidate->id }}.assigned_start_on" :value="($links[$candidate->id] ?? null)?->assigned_start_on?->toDateString()" label="Bắt đầu nếu có" type="date" />
                                    <x-projects.execution-input name="dates[{{ $candidate->id }}][assigned_due_on]" old-key="dates.{{ $candidate->id }}.assigned_due_on" :value="($links[$candidate->id] ?? null)?->assigned_due_on?->toDateString()" label="Hạn thực hiện nếu có" type="date" />
                                </div>
                            </details>
                        </div>
                    @empty
                        <p class="p-3 text-sm text-slate-600">Chưa có đề tài phù hợp trong danh sách.</p>
                    @endforelse
                </div>
            </fieldset>
            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white">Lưu quyết định</button>
        </form>
    </div>
@endsection
