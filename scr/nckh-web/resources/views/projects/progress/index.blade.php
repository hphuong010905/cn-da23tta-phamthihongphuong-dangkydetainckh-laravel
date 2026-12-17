@extends('layouts.portal')
@section('title', 'Theo dõi tiến độ')
@section('content')
    <h1 class="mb-4 text-2xl font-bold">Tiến độ các đề tài đang thực hiện</h1>
    <ul class="mb-4 space-y-2">
        @forelse ($projects as $project)
            <li class="rounded-xl border border-slate-200 bg-white p-4">
                <a class="break-words font-semibold text-blue-700" href="{{ route('progress.show', $project) }}">{{ $project->title }}</a>
                <p class="text-sm text-slate-600">{{ $project->progress_periods_count }} kỳ báo cáo đã tạo</p>
            </li>
        @empty
            <li class="text-sm text-slate-600">Chưa có đề tài đang thực hiện.</li>
        @endforelse
    </ul>
    {{ $projects->links() }}
@endsection
