@props(['name', 'label', 'type' => 'text', 'oldKey' => null, 'value' => null])

<label class="block min-w-0 {{ $attributes->get('class') }}">
    <span class="mb-1 block text-sm font-medium text-slate-800">{{ $label }}</span>
    @php($inputValue = old($oldKey ?? $name, $value))
    <input name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'file') value="{{ is_scalar($inputValue) ? $inputValue : '' }}" @endif
        {{ $attributes->except('class')->merge(['class' => 'w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm']) }}>
</label>
