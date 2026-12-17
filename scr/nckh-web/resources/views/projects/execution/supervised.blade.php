@extends('layouts.portal')

@section('title', 'Văn bản đề tài hướng dẫn')

@section('content')
    <h1 class="mb-5 text-2xl font-bold">Văn bản đề tài hướng dẫn</h1>
    <ul class="mb-4 space-y-2">
        @forelse ($projects as $project)
            <li class="rounded-xl border border-slate-200 bg-white p-4">
                <a href="{{ route('execution.show', $project) }}" class="block break-words text-sm font-semibold text-blue-700 hover:underline">{{ $project->title }}</a>
            </li>
        @empty
            <li class="text-sm text-slate-600">Bạn chưa được phân công hướng dẫn đề tài nào.</li>
        @endforelse
    </ul>
    {{ $projects->links() }}
@endsection
