@props(['items' => [], 'mobile' => false])

@if ($items !== [])
    <nav aria-label="{{ $mobile ? 'Điều hướng nghiệp vụ trên thiết bị nhỏ' : 'Điều hướng nghiệp vụ' }}" class="{{ $mobile ? 'space-y-1' : 'flex items-center gap-1' }}">
        @foreach ($items as $item)
            @php($active = request()->routeIs(...$item['active']))
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif @class([
                'rounded-lg px-3 text-sm transition-colors',
                'py-3' => $mobile,
                'py-2' => ! $mobile,
                'block' => $mobile,
                'font-semibold bg-blue-100 text-site-footer ring-1 ring-blue-300' => $active,
                'font-medium text-site-footer hover:bg-blue-50 hover:text-blue-700' => ! $active,
            ])>{{ $item['label'] }}</a>
        @endforeach
    </nav>
@endif
