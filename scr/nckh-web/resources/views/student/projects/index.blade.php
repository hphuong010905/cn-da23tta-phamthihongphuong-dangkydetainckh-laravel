@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài của tôi')

@section('content')
    <div>
    <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="font-bold text-site-footer">Hồ sơ đề tài của tôi</h1>
            <p class="mt-2 text-slate-700">Hiển thị các đề tài bạn làm chủ nhiệm hoặc tham gia với vai trò thành viên.</p>
        </div>
        @unless ($hasUnfinishedProject)
            <a href="{{ route('student.projects.create') }}" class="portal-button w-full sm:w-auto">Đăng ký đề tài</a>
        @endunless
    </div>

    @if ($hasUnfinishedProject)
        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm leading-6 text-blue-950" role="status">
            {{ $unfinishedProjectMessage }} Bạn vẫn có thể xem và bổ sung hồ sơ hiện có khi được yêu cầu, hoặc tham gia nhóm đề tài khác.
        </div>
    @endif

    <div class="space-y-3">
        @forelse ($projects as $project)
            <article class="portal-panel">
                <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_auto]">
                    <div class="min-w-0">
                        <p class="portal-meta font-medium">Hồ sơ #{{ $project->id }}</p>
                        <h2 class="portal-card-title mt-1">{{ $project->title }}</h2>
                        <p class="mt-1 text-slate-700">Giảng viên hướng dẫn: {{ $project->supervisorLecturer->name }}</p>
                        @if ($project->principal_student_id === $studentId)
                            <x-site.project-products :products="\App\Services\Projects\ProposalClassifications::labels($products[$project->id] ?? [])" class="mt-2" />
                        @endif
                        <p class="portal-meta mt-1">Gửi lúc {{ $project->submitted_at->format('d/m/Y H:i') }}
                            @if ($project->execution_started_on && $project->current_due_on) · Hạn thực hiện {{ $project->current_due_on->format('d/m/Y') }} @endif
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start md:justify-end">
                        @if ($project->principal_student_id === $studentId)
                            <span class="portal-pill bg-blue-100 text-blue-800">Chủ nhiệm</span>
                        @else
                            <span class="portal-pill bg-slate-100 text-slate-700">Thành viên</span>
                        @endif
                        <x-site.project-status :status="$project->status" />
                        @if ($project->principal_student_id === $studentId || $project->execution_started_on)
                            <x-site.project-stage :stage="$project->lifecycle_stage" />
                        @endif
                        @if ($project->principal_student_id === $studentId)
                            <a href="{{ route('student.projects.show', $project) }}" class="portal-action-link">Xem chi tiết</a>
                        @endif
                        @if ($project->execution_started_on)
                            <a href="{{ route('progress.show', $project) }}" class="portal-action-link">Kế hoạch và tiến độ</a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="portal-empty">
                <p class="font-semibold text-slate-900">Bạn chưa có đề tài nào trong danh sách.</p>
                <p class="mt-2 text-sm text-slate-600">Đề tài bạn làm chủ nhiệm hoặc tham gia với vai trò thành viên sẽ xuất hiện tại đây.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $projects->links() }}</div>
    </div>
@endsection
