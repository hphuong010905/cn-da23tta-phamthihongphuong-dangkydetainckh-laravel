@extends('layouts.portal')

@section('title', 'Văn bản đề tài hướng dẫn')

@section('content')
    <h1 class="mb-5 font-bold text-site-footer">Văn bản đề tài hướng dẫn</h1>
    <form method="GET" action="{{ route('execution.supervised') }}" class="portal-panel mb-4 flex flex-wrap items-end gap-3">
        <x-site.product-filter :selected="$product" />
        <button class="portal-button">Lọc đề tài</button>
        <a class="portal-button-secondary" href="{{ route('execution.supervised') }}">Đặt lại</a>
        @error('product')<p class="text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
    </form>
    <ul class="mb-4 space-y-2">
        @forelse ($projects as $project)
            <li class="portal-panel">
                <h2 class="portal-card-title"><a href="{{ route('execution.show', $project) }}" class="text-blue-800 underline-offset-4 hover:underline">{{ $project->title }}</a></h2>
                <x-site.project-products :products="\App\Services\Projects\ProposalClassifications::labels(array_key_exists($project->id, $products) ? $products[$project->id] : [])" class="mt-2" />
                @if ($project->execution_started_on)
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-site.project-stage :stage="$project->lifecycle_stage" />
                        @if ($project->current_due_on)
                            <span class="portal-meta">Hạn thực hiện {{ $project->current_due_on->format('d/m/Y') }}</span>
                        @endif
                    </div>
                @endif
            </li>
        @empty
            <li class="portal-empty">Bạn chưa được phân công hướng dẫn đề tài nào.</li>
        @endforelse
    </ul>
    {{ $projects->links() }}
@endsection
