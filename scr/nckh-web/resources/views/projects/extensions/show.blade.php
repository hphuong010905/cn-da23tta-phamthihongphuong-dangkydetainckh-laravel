@extends('layouts.portal')
@section('title', 'Gia hạn đề tài')
@section('content')
    <div class="mx-auto max-w-5xl space-y-5">
        <header class="space-y-2">
            <a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('execution.show', $project) }}">← Văn bản và thực hiện</a>
            <h1 class="text-2xl font-bold">Gia hạn đề tài</h1>
            <p class="break-words text-slate-700">{{ $project->title }}</p>
            <dl class="grid gap-2 rounded-xl border border-slate-200 bg-white p-4 text-sm sm:grid-cols-3">
                <div><dt class="text-slate-600">Hạn gốc</dt><dd class="font-semibold">{{ $project->original_due_on?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-slate-600">Hạn hiện hành</dt><dd class="font-semibold">{{ $project->current_due_on?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-slate-600">Hợp đồng đang hiệu lực</dt><dd class="break-words font-semibold">{{ $contract?->contract_number ?? '—' }}</dd></div>
            </dl>
            @if ($running)
                <a href="{{ route('progress.show', $project) }}" class="inline-block text-sm font-semibold text-blue-700 hover:underline">Mở kế hoạch và tiến độ</a>
            @endif
        </header>

        <x-projects.execution-errors />
        @if ($canSubmit)
            <details class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5" @if(old('requested_due_on')) open @endif>
                <summary class="cursor-pointer font-semibold text-blue-700">Nộp đơn đề nghị gia hạn</summary>
                <p class="mt-2 text-sm text-slate-600">{{ \App\Services\Projects\ProjectExtensions::REFERENCE }}</p>
                @if ($warnFrequency)
                    <p class="mt-2 text-sm font-medium text-amber-800">Đề tài đã có quyết định chấp thuận gia hạn trong lịch sử.</p>
                @endif
                <form method="POST" enctype="multipart/form-data" action="{{ route('extensions.submit', $project) }}" class="mt-3 space-y-3">
                    @csrf
                    <input type="hidden" name="previous_request_id" value="{{ $active?->id ?? 0 }}">
                    <input type="hidden" name="contract_id" value="{{ $contract->id }}">
                    <input type="hidden" name="previous_due_on" value="{{ $project->current_due_on->toDateString() }}">
                    <x-projects.execution-input type="date" name="requested_due_on" label="Hạn đề nghị mới" :min="$project->current_due_on->copy()->addDay()->toDateString()" required />
                    <x-projects.extension-note name="completed_work" label="Công việc đã thực hiện" required />
                    <x-projects.extension-note name="remaining_work" label="Công việc còn lại" required />
                    <x-projects.extension-note name="reason" label="Lý do đề nghị" required />
                    <x-projects.execution-input type="file" name="file" label="Đơn và minh chứng (PDF/DOCX, tối đa 10 MiB)" accept=".pdf,.docx" required />
                    <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white">Gửi đơn gia hạn</button>
                </form>
            </details>
        @endif

        <section class="space-y-3">
            <h2 class="text-lg font-semibold">Lịch sử đề nghị gia hạn</h2>
            @forelse ($applications as $application)
                @include('projects.extensions.application')
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600">Chưa có đơn đề nghị gia hạn.</p>
            @endforelse
        </section>
    </div>
@endsection
