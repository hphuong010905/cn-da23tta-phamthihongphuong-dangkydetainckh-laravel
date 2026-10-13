<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Tổng quan') | NCKH sinh viên · Nguyên mẫu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="prototype-ui min-h-dvh bg-slate-50 text-slate-700 antialiased">
    <a href="#noi-dung" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-slate-900">Đến nội dung chính</a>

    <aside class="fixed inset-y-0 left-0 z-30 hidden w-72 overflow-y-auto bg-slate-900 lg:block" aria-label="Thanh điều hướng chính">
        <x-prototype.sidebar />
    </aside>

    <dialog id="prototype-menu" class="prototype-menu fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-[min(20rem,calc(100vw-2rem))] max-w-none overflow-y-auto border-0 bg-slate-900 p-0 text-white" data-prototype-menu aria-labelledby="prototype-menu-title">
        <div class="flex items-center justify-between border-b border-white/10 px-5 py-3">
            <h2 id="prototype-menu-title" class="text-sm font-semibold">Điều hướng</h2>
            <button type="button" class="flex size-11 items-center justify-center rounded-lg text-slate-300 hover:bg-white/10 hover:text-white" data-prototype-menu-close aria-label="Đóng menu điều hướng" autofocus>
                <x-prototype.icon name="close" />
            </button>
        </div>
        <x-prototype.sidebar class="min-h-[calc(100%-4.5rem)]" />
    </dialog>

    <div class="flex min-h-dvh flex-col lg:pl-72">
        <x-prototype.header />
        <main id="noi-dung" class="prototype-page-content mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-8 sm:py-8" tabindex="-1">
            @yield('content')
        </main>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-5 text-xs leading-5 text-slate-500 sm:px-8">
            <p>Trường Kỹ thuật và Công nghệ · Đại học Trà Vinh</p>
            <p>UI-02 · Giao diện và dữ liệu minh họa</p>
        </footer>
    </div>
</body>
</html>
