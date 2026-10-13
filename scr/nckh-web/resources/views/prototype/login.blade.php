@extends('layouts.guest')

@section('title', 'Đăng nhập mẫu')

@section('content')
    <div class="grid min-h-dvh lg:grid-cols-2">
        <section class="prototype-blueprint relative flex flex-col overflow-hidden bg-slate-900 px-6 py-8 text-white sm:px-12 lg:min-h-dvh lg:px-14 lg:py-12 xl:px-20" aria-label="Giới thiệu hệ thống">
            <x-prototype.brand :inverse="true" />

            <div class="relative z-10 my-auto hidden max-w-xl py-16 lg:block">
                <span class="inline-flex items-center gap-2 rounded-full border border-teal-300/20 bg-teal-300/5 px-3 py-1.5 text-xs font-medium text-teal-200">
                    <span class="size-1.5 rounded-full bg-teal-300"></span>
                    Không gian nghiên cứu của sinh viên
                </span>
                <h2 class="mt-6 text-3xl leading-tight font-semibold tracking-tight sm:text-4xl xl:text-5xl">Từ một ý tưởng,<br><span class="text-teal-200">mở ra những<br class="hidden xl:block"> khám phá mới.</span></h2>
                <p class="mt-6 max-w-md text-sm leading-7 text-slate-300 sm:text-base">Một không gian chung cho thông tin đề tài, hồ sơ nghiên cứu và những cột mốc quan trọng.</p>

                <div class="mt-10 hidden grid-cols-3 gap-4 border-t border-white/10 pt-8 lg:grid">
                    <div>
                        <x-prototype.icon name="file" class="size-6 text-teal-200" />
                        <p class="mt-3 text-sm font-medium">Hồ sơ đề tài</p>
                        <p class="mt-1 text-xs leading-5 text-slate-400">Thông tin tập trung</p>
                    </div>
                    <div>
                        <x-prototype.icon name="calendar" class="size-6 text-teal-200" />
                        <p class="mt-3 text-sm font-medium">Lịch & thông báo</p>
                        <p class="mt-1 text-xs leading-5 text-slate-400">Dễ dàng theo dõi</p>
                    </div>
                    <div>
                        <x-prototype.icon name="book" class="size-6 text-teal-200" />
                        <p class="mt-3 text-sm font-medium">Biểu mẫu</p>
                        <p class="mt-1 text-xs leading-5 text-slate-400">Thuận tiện tra cứu</p>
                    </div>
                </div>
            </div>

            <p class="relative z-10 mt-5 text-xs leading-6 text-slate-400 lg:mt-0">Trường Kỹ thuật và Công nghệ<br>Đại học Trà Vinh · Giao diện nguyên mẫu UI-01</p>
        </section>

        <section class="flex flex-col justify-center px-5 py-10 sm:px-12 lg:px-10 xl:px-20" aria-labelledby="login-title">
            <div class="mx-auto w-full max-w-md">
                <span class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Bản xem trước UI-01</span>
                <h1 id="login-title" class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">Đăng nhập</h1>
                <p class="mt-3 text-sm leading-6 text-slate-500">HỆ THỐNG ĐĂNG KÝ ĐỀ TÀI NGHIÊN CỨU KHOA HỌC CỦA SINH VIÊN</p>

                <x-prototype.notice :compact="true" class="mt-6" />

                {{-- Deliberately no form, name, submit button, or credential handler. --}}
                <div class="mt-7 space-y-5" role="group" aria-label="Các ô đăng nhập minh họa" aria-describedby="login-preview-note">
                    <div>
                        <label for="preview-identity" class="block text-sm font-semibold text-slate-700">Tài khoản <span class="font-normal text-slate-500">(minh họa)</span></label>
                        <input id="preview-identity" type="text" autocomplete="off" spellcheck="false" placeholder="Nhập tài khoản minh họa" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400">
                    </div>
                    <div>
                        <label for="preview-password" class="block text-sm font-semibold text-slate-700">Mật khẩu <span class="font-normal text-slate-500">(minh họa)</span></label>
                        <input id="preview-password" type="password" autocomplete="off" placeholder="Nhập mật khẩu minh họa" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400">
                    </div>
                    <p id="login-preview-note" class="flex items-start gap-2 text-xs leading-5 text-slate-500">
                        <x-prototype.icon name="lock" class="mt-0.5 size-4" />
                        Các ô nhập chỉ minh họa bố cục. Ứng dụng không gửi hoặc lưu tài khoản, mật khẩu.
                    </p>
                    <a href="{{ route('prototype.dashboard') }}" class="flex min-h-12 items-center justify-center gap-3 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-slate-700">
                        Xem Dashboard mẫu
                        <x-prototype.icon name="arrow-right" class="size-4" />
                    </a>
                </div>

                <div class="mt-8 border-t border-slate-200 pt-5 text-center text-xs leading-6 text-slate-500">
                    <p>Đây là bản xem thử giao diện, chưa kết nối xác thực.</p>
                    <p>Không cần tài khoản để xem Dashboard mẫu.</p>
                </div>
            </div>
        </section>
    </div>
@endsection
