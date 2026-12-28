@extends('layouts.portal')

@section('title', 'Biểu mẫu')

@section('content')
    <h1 class="text-2xl font-bold text-site-footer sm:text-3xl">Biểu mẫu</h1>
    <p class="mt-2 text-slate-600">Tải biểu mẫu và tài liệu tham khảo đang được công bố trên Cổng.</p>

    <div class="my-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($templates as $template)
            <article class="portal-panel flex flex-col items-start">
                <p class="text-sm font-medium text-blue-700 [overflow-wrap:anywhere]">{{ $template->category }} · {{ $template->template_code }}</p>
                <h2 class="portal-card-title mt-2">{{ $template->template_name }}</h2>
                <p class="portal-meta mt-1">Phiên bản {{ $template->version_number }} · Công bố {{ $template->published_at->format('d/m/Y') }}</p>
                @if ($template->description)
                    <p class="mt-2 whitespace-pre-wrap text-slate-700">{{ $template->description }}</p>
                @endif
                <a class="portal-button-secondary mt-4"
                   href="{{ route('templates.download', $template) }}">Tải biểu mẫu</a>
            </article>
        @empty
            <p class="portal-empty col-span-full">Chưa có biểu mẫu được công bố.</p>
        @endforelse
    </div>
    @if ($templates instanceof \Illuminate\Contracts\Pagination\Paginator)
        {{ $templates->links() }}
    @endif
@endsection
