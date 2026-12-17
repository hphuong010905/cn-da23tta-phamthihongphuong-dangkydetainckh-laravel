@extends('layouts.portal')

@section('title', 'Biểu mẫu')

@section('content')
    <h1 class="text-2xl font-bold text-site-footer sm:text-3xl">Biểu mẫu</h1>
    <p class="mt-2 text-slate-600">Tải biểu mẫu và tài liệu tham khảo đang được công bố trên Cổng.</p>

    <div class="my-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($templates as $template)
            <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-blue-700 [overflow-wrap:anywhere]">{{ $template->category }} · {{ $template->template_code }}</p>
                <h2 class="mt-2 text-lg font-bold [overflow-wrap:anywhere]">{{ $template->template_name }}</h2>
                <p class="mt-1 text-sm text-slate-600">Phiên bản {{ $template->version_number }} · Công bố {{ $template->published_at->format('d/m/Y') }}</p>
                @if ($template->description)
                    <p class="mt-2 whitespace-pre-wrap text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $template->description }}</p>
                @endif
                <a class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"
                   href="{{ route('templates.download', $template) }}">Tải biểu mẫu</a>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white p-5 text-slate-600">Chưa có biểu mẫu được công bố.</p>
        @endforelse
    </div>
    @if ($templates instanceof \Illuminate\Contracts\Pagination\Paginator)
        {{ $templates->links() }}
    @endif
@endsection
