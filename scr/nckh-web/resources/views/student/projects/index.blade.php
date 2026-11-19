@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài của tôi')

@section('content')
    <div class="mx-auto max-w-6xl">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Khu vực sinh viên</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">Hồ sơ đề tài của tôi</h1>
            <p class="mt-2 text-sm text-slate-600">Chỉ hiển thị hồ sơ do bạn là chủ nhiệm và đã gửi thành công.</p>
        </div>
        @unless ($hasUnfinishedProject)
            <a href="{{ route('student.projects.create') }}" class="inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Đăng ký đề tài</a>
        @endunless
    </div>

    @if ($hasUnfinishedProject)
        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm leading-6 text-blue-950" role="status">
            {{ $unfinishedProjectMessage }} Bạn vẫn có thể xem và bổ sung hồ sơ hiện có khi được yêu cầu, hoặc tham gia nhóm đề tài khác.
        </div>
    @endif

    <div class="space-y-3">
        @forelse ($projects as $project)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hồ sơ #{{ $project->id }}</p>
                        <h2 class="mt-2 break-words text-lg font-semibold text-slate-900">{{ $project->title }}</h2>
                        <p class="mt-2 text-sm text-slate-600">Giảng viên hướng dẫn: {{ $project->supervisorLecturer->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">Gửi lúc {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-site.project-status :status="$project->status" />
                        <a href="{{ route('student.projects.show', $project) }}" class="text-sm font-semibold text-blue-700 hover:underline">Xem chi tiết</a>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                <p class="font-semibold text-slate-900">Bạn chưa gửi hồ sơ đề tài nào.</p>
                <p class="mt-2 text-sm text-slate-600">Chọn “Đăng ký đề tài” để tạo và gửi hồ sơ đầu tiên.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $projects->links() }}</div>
    </div>
@endsection
