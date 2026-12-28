@props(['metrics'])

<dl {{ $attributes->class('grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4') }}>
    @foreach ($metrics as $label => $value)
        <div class="portal-panel min-w-0">
            <dt class="text-sm text-slate-700">{{ $label }}</dt>
            <dd class="mt-1 text-2xl font-semibold text-site-footer">{{ number_format($value, 0, ',', '.') }}</dd>
        </div>
    @endforeach
</dl>
