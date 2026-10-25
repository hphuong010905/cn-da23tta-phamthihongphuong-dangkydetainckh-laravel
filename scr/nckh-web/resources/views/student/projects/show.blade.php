@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài #' . $project->id)

@section('content')
    <div class="mx-auto max-w-6xl">
    <a href="{{ route('student.projects.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Hồ sơ của tôi</a>
    <div class="mt-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hồ sơ #{{ $project->id }}</p>
            <h1 class="mt-2 break-words text-2xl font-bold text-slate-900 sm:text-3xl">{{ $project->title }}</h1>
            <p class="mt-2 text-sm text-slate-600">Gửi lúc {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
        </div>
        <span class="rounded-full bg-green-50 px-3 py-2 text-sm font-semibold text-green-800">{{ $project->status->label() }}</span>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Người tham gia</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="font-semibold text-slate-700">Chủ nhiệm</dt><dd class="mt-1 break-words text-slate-600">{{ $project->principalStudent->name }} ({{ $project->principalStudent->email }})</dd></div>
                <div><dt class="font-semibold text-slate-700">Giảng viên hướng dẫn</dt><dd class="mt-1 break-words text-slate-600">{{ $project->supervisorLecturer->name }} ({{ $project->supervisorLecturer->email }})</dd></div>
            </dl>
            <h3 class="mt-6 text-sm font-semibold text-slate-700">Thành viên bổ sung</h3>
            <ul class="mt-2 space-y-2 text-sm text-slate-600">
                @forelse ($project->members as $member)
                    <li class="break-words rounded-lg bg-slate-50 px-3 py-2">{{ $member->name }} · {{ $member->email }}@if ($member->student_code) · {{ $member->student_code }} @endif</li>
                @empty
                    <li>Không có thành viên bổ sung.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Tệp thuyết minh</h2>
            @if ($currentDocument)
                <p class="mt-4 break-all text-sm font-medium text-slate-800">{{ $currentDocument->original_name }}</p>
                <p class="mt-1 text-xs text-slate-600">Phiên bản {{ $currentDocument->version_number }} · {{ number_format($currentDocument->size_bytes / 1024, 1) }} KiB</p>
                <a href="{{ route('student.projects.documents.download', [$project, $currentDocument]) }}" class="mt-5 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Tải tệp</a>
            @else
                <p class="mt-4 text-sm text-slate-600">Không tìm thấy thông tin tệp.</p>
            @endif
        </section>
    </div>
    </div>
@endsection
