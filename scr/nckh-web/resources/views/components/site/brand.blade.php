@props(['compact' => false, 'href' => null, 'inverse' => false])

<a href="{{ $href ?? route('public.home') }}" {{ $attributes->class([
    'inline-flex min-w-0 items-center gap-3 rounded-lg',
    'text-white' => $inverse,
    'text-slate-900' => ! $inverse,
]) }}>
    <img src="{{ asset('images/logo-tvu.png') }}" alt="Logo Đại học Trà Vinh" width="{{ $compact ? 36 : 44 }}" height="{{ $compact ? 36 : 44 }}" class="shrink-0 object-contain">
    <span class="min-w-0 break-words font-semibold leading-snug {{ $compact ? 'text-sm' : 'text-sm sm:text-base' }}">Cổng Đăng ký NCKH Sinh viên</span>
</a>
