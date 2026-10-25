@props(['items' => [], 'mobile' => false])

@if ($items !== [])
    <nav aria-label="{{ $mobile ? 'Điều hướng nghiệp vụ trên thiết bị nhỏ' : 'Điều hướng nghiệp vụ' }}" class="{{ $mobile ? 'space-y-1' : 'flex items-center gap-1' }}">
        @foreach ($items as $item)
            @php($active = request()->routeIs(...$item['active']))
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif @class([
                'rounded-lg px-3 py-2 text-sm transition-colors',
                'block' => $mobile,
                'font-semibold bg-blue-50 text-blue-700' => $active,
                'font-medium text-slate-600 hover:bg-blue-50 hover:text-blue-700' => ! $active,
            ])>{{ $item['label'] }}</a>
        @endforeach
    </nav>
@endif
