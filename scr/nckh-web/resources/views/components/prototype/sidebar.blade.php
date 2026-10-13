<div {{ $attributes->class(['flex min-h-full flex-col px-5 py-6 text-slate-300']) }}>
    <x-prototype.brand :inverse="true" />

    @php
        $items = [
            ['route' => 'prototype.dashboard', 'label' => 'Tổng quan', 'icon' => 'home'],
            ['route' => 'prototype.projects', 'label' => 'Hồ sơ minh họa', 'icon' => 'file'],
            ['route' => 'prototype.schedule', 'label' => 'Lịch minh họa', 'icon' => 'calendar'],
            ['route' => 'prototype.documents', 'label' => 'Biểu mẫu minh họa', 'icon' => 'book'],
        ];
    @endphp

    <div class="mt-6 border-t border-white/10 pt-6">
        <p class="px-3 text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Không gian nghiên cứu</p>
        <nav class="mt-4 space-y-1.5" aria-label="Điều hướng nguyên mẫu">
            @foreach ($items as $item)
                @php($active = request()->routeIs($item['route'], $item['route'].'.*'))
                <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                    @class([
                        'flex items-center gap-3 rounded-xl px-3 py-3 text-sm transition-colors duration-150',
                        'bg-white/10 font-semibold text-white ring-1 ring-inset ring-white/10' => $active,
                        'text-slate-300 hover:bg-white/5 hover:text-white' => ! $active,
                    ])>
                    <x-prototype.icon :name="$item['icon']" :class="$active ? 'text-teal-300' : 'text-slate-400'" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    <div class="mt-auto pt-10">
        <div class="rounded-xl border border-white/10 bg-white/5 p-4">
            <span class="inline-flex items-center gap-2 text-xs font-semibold text-teal-200"><span class="size-1.5 rounded-full bg-teal-300"></span>Bản xem trước · UI-02</span>
            <p class="mt-2 text-xs leading-6 text-slate-400">Khám phá bố cục và dữ liệu mẫu của không gian nghiên cứu.</p>
        </div>
        <a href="{{ route('prototype.login') }}" class="mt-5 flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-white/5 hover:text-white">
            <x-prototype.icon name="arrow-left" class="size-4" />
            Về trang đăng nhập mẫu
        </a>
        <p class="mt-5 px-3 text-[11px] text-slate-500">Đồ án · Đại học Trà Vinh</p>
    </div>
</div>
