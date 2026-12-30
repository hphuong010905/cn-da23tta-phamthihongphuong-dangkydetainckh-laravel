<!DOCTYPE html>
<html lang="vi" class="scroll-pt-32 xl:scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Trang chủ') | Cổng Đăng ký NCKH Sinh viên</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="portal-ui flex min-h-dvh flex-col bg-site-content font-sans text-slate-900 antialiased">
    <a href="#noi-dung" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3">Đến nội dung chính</a>
    <x-site.header />

    <main id="noi-dung" class="portal-container flex-1 py-6 sm:py-8" tabindex="-1">
        @if (session('status'))
            <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-900" role="status">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <x-site.footer />
</body>
</html>
