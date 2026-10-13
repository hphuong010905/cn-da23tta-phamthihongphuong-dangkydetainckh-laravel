<header class="sticky top-0 z-20 flex min-h-20 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 sm:px-8">
    <div class="flex min-w-0 items-center gap-3">
        <button type="button" class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 lg:hidden" data-prototype-menu-open aria-controls="prototype-menu" aria-expanded="false" aria-label="Mở menu điều hướng">
            <x-prototype.icon name="menu" />
        </button>
        <div class="min-w-0">
            <p class="text-[10px] font-semibold uppercase tracking-[0.13em] text-slate-500 sm:text-xs">Nghiên cứu khoa học sinh viên</p>
            <p class="mt-1 text-sm font-semibold text-slate-900">@yield('title', 'Tổng quan')</p>
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-3">
        <span class="hidden rounded-full border border-teal-200 bg-teal-50 px-3 py-1 text-xs font-medium text-teal-800 sm:inline-flex">Giao diện nguyên mẫu</span>
        <div class="hidden border-l border-slate-200 pl-4 text-right xl:block">
            <p class="text-sm font-semibold text-slate-700">Người xem mẫu</p>
            <p class="text-xs text-slate-500">Chưa đăng nhập</p>
        </div>
        <span class="flex size-10 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600" aria-label="Chế độ xem mẫu">UI</span>
    </div>
</header>
