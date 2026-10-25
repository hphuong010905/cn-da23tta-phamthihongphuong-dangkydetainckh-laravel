<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | NCKH sinh viên</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal-ui min-h-dvh bg-slate-50 font-sans text-slate-800 antialiased">
    <a href="#noi-dung" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3">Đến nội dung chính</a>
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="{{ auth()->check() ? route('home') : route('login') }}" class="flex min-w-0 items-center gap-3 rounded-lg text-slate-900">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 font-bold text-white">N</span>
                <span class="max-w-72 text-sm font-semibold leading-5 break-words">HỆ THỐNG ĐĂNG KÝ ĐỀ TÀI NGHIÊN CỨU KHOA HỌC CỦA SINH VIÊN</span>
            </a>
            @auth
                <div class="flex min-w-0 flex-wrap items-center gap-3 text-sm">
                    <span class="break-words text-slate-600">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-medium text-slate-700 transition-colors hover:border-blue-200 hover:bg-blue-50">Đăng xuất</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>
    <main id="noi-dung" class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-12" tabindex="-1">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
