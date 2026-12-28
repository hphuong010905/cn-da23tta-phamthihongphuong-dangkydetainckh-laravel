@extends('layouts.portal')
@section('title', 'Theo dõi tiến độ')
@section('content')
    <h1 class="mb-4 font-bold text-site-footer">Tiến độ các đề tài đang thực hiện</h1>
    <ul class="mb-4 space-y-2">
        @forelse ($projects as $project)
            <li class="portal-panel">
                <h2 class="portal-card-title"><a class="text-blue-800 underline-offset-4 hover:underline" href="{{ route('progress.show', $project) }}">{{ $project->title }}</a></h2>
                <p class="portal-meta mt-2">{{ $project->progress_periods_count }} kỳ báo cáo đã tạo
                    @if ($project->current_due_on) · Hạn thực hiện {{ $project->current_due_on->format('d/m/Y') }} @endif
                </p>
            </li>
        @empty
            <li class="portal-empty">Chưa có đề tài đang thực hiện.</li>
        @endforelse
    </ul>
    {{ $projects->links() }}
@endsection
