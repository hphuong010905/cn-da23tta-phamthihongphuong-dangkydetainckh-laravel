@props(['items' => [], 'mobile' => false])

@if ($items !== [])
    <nav aria-label="{{ $mobile ? 'Điều hướng nghiệp vụ trên thiết bị nhỏ' : 'Điều hướng nghiệp vụ' }}" class="{{ $mobile ? 'space-y-1 text-site-footer' : 'flex flex-wrap items-center justify-center gap-1 text-blue-100' }}">
        @foreach ($items as $item)
            @php($active = request()->routeIs(...$item['active']))
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif @class([
                'portal-nav-link flex min-h-11 items-center px-3 py-2 text-base',
                'font-semibold' => $active,
                'font-medium' => ! $active,
            ])>{{ $item['label'] }}</a>
        @endforeach
    </nav>
@endif
