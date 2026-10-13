<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Đăng nhập mẫu') | NCKH sinh viên · Nguyên mẫu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="prototype-ui min-h-dvh bg-slate-50 text-slate-700 antialiased">
    <a href="#noi-dung" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-slate-900">Đến nội dung chính</a>
    <main id="noi-dung" class="min-h-dvh" tabindex="-1">
        @yield('content')
    </main>
</body>
</html>
