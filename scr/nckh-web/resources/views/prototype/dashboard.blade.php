@extends('layouts.app')

@section('title', 'Tổng quan')

@section('content')
    <div class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Không gian nghiên cứu</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">Tổng quan</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Chào bạn, cùng khám phá các khu vực của giao diện nguyên mẫu.</p>
    </div>

    <x-prototype.notice />

    <section class="mt-6 grid gap-4 sm:grid-cols-3" aria-label="Số liệu minh họa">
        <x-prototype.stat-card label="Hồ sơ minh họa" :value="count($sampleProjects)" icon="file" description="Nội dung giả định để xem bố cục" />
        <x-prototype.stat-card label="Lịch minh họa" :value="count($sampleEvents)" icon="calendar" description="Không phải lịch tổ chức thực tế" />
        <x-prototype.stat-card label="Biểu mẫu minh họa" :value="count($sampleTemplates)" icon="book" description="Chưa có tệp để tải xuống" />
    </section>

    <section class="mt-8" aria-labelledby="explore-title">
        <div class="mb-4">
            <h2 id="explore-title" class="text-lg font-semibold text-slate-900">Khám phá từng trang</h2>
            <p class="mt-1 text-sm leading-6 text-slate-500">Chọn một danh mục để xem nội dung minh họa trên trang riêng.</p>
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <span class="flex size-11 items-center justify-center rounded-xl bg-teal-50 text-teal-700"><x-prototype.icon name="file" /></span>
                <h3 class="mt-5 text-base font-semibold text-slate-900">Hồ sơ minh họa</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Xem cách danh sách đề tài và nhóm được trình bày.</p>
                <a href="{{ route('prototype.projects') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 transition-colors duration-150 hover:text-teal-900">
                    Xem hồ sơ mẫu <x-prototype.icon name="arrow-right" class="size-4" />
                </a>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <span class="flex size-11 items-center justify-center rounded-xl bg-teal-50 text-teal-700"><x-prototype.icon name="calendar" /></span>
                <h3 class="mt-5 text-base font-semibold text-slate-900">Lịch minh họa</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Xem mẫu hiển thị ngày, giờ và địa điểm.</p>
                <a href="{{ route('prototype.schedule') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 transition-colors duration-150 hover:text-teal-900">
                    Xem lịch mẫu <x-prototype.icon name="arrow-right" class="size-4" />
                </a>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <span class="flex size-11 items-center justify-center rounded-xl bg-teal-50 text-teal-700"><x-prototype.icon name="book" /></span>
                <h3 class="mt-5 text-base font-semibold text-slate-900">Biểu mẫu minh họa</h3>
                <p class="mt-2 text-sm leading-6 text-slate-500">Xem bố cục danh mục biểu mẫu tham khảo.</p>
                <a href="{{ route('prototype.documents') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 transition-colors duration-150 hover:text-teal-900">
                    Xem biểu mẫu mẫu <x-prototype.icon name="arrow-right" class="size-4" />
                </a>
            </article>
        </div>
    </section>

    <p class="mt-6 text-xs leading-6 text-slate-500">HỆ THỐNG ĐĂNG KÝ ĐỀ TÀI NGHIÊN CỨU KHOA HỌC CỦA SINH VIÊN · Bản nguyên mẫu phục vụ xem xét giao diện.</p>
@endsection
