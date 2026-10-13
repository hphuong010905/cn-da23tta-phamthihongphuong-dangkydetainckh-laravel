@extends('layouts.app')

@section('title', 'Biểu mẫu minh họa')

@section('content')
    <div class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Không gian nghiên cứu</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">Biểu mẫu minh họa</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Bố cục xem trước danh mục biểu mẫu; tên gọi chưa được xác nhận chính thức.</p>
    </div>

    <x-prototype.notice />

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white" aria-labelledby="documents-title">
        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
            <h2 id="documents-title" class="text-base font-semibold text-slate-900">Danh sách biểu mẫu mẫu</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">Chưa có tệp thật hoặc chức năng tải xuống.</p>
        </div>
        <ul class="divide-y divide-slate-100 px-5 sm:px-6">
            @foreach ($sampleTemplates as $template)
                <li class="flex items-center gap-3 py-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-teal-50 text-teal-700"><x-prototype.icon name="book" /></span>
                    <div>
                        <h3 class="text-sm leading-6 font-medium text-slate-700">{{ $template }}</h3>
                        <p class="text-xs leading-5 text-slate-500">Minh họa · Chưa có tệp tải xuống</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
