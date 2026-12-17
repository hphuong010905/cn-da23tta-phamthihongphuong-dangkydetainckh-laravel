@props(['name', 'label', 'value' => ''])
<label class="block text-sm font-medium">
    {{ $label }}
    <textarea name="{{ $name }}" rows="2" maxlength="5000" {{ $attributes->class('mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 font-normal') }}>{{ is_string(old($name, $value)) ? old($name, $value) : '' }}</textarea>
</label>
