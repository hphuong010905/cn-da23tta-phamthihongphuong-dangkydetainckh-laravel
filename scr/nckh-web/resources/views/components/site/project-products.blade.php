@props(['products' => []])

<div {{ $attributes->class('flex flex-wrap items-center gap-x-2 gap-y-1 text-sm') }}>
    <span class="font-medium text-slate-700">Sản phẩm dự kiến</span>
    @forelse ($products as $product)
        <span class="portal-pill bg-blue-50 text-blue-900">{{ $product }}</span>
    @empty
        <span class="text-slate-600">Chưa phân loại</span>
    @endforelse
</div>
