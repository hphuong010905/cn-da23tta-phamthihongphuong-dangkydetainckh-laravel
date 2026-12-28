@props(['enabled', 'classifications' => []])

@if ($enabled)
    @php
        $selected = old('product_types', collect($classifications)->pluck('type')->all());
        $quantities = old('product_quantities', collect($classifications)->pluck('quantity', 'type')->all());
        $groups = collect(\App\Enums\ResearchProductType::cases())->groupBy(fn ($type) => $type->group());
    @endphp
    <fieldset class="my-4 space-y-3">
        <legend class="font-semibold text-site-footer">Loại sản phẩm NCKH dự kiến</legend>
        <p class="text-sm text-slate-600">Chọn ít nhất một loại. Có thể bỏ trống số lượng dự kiến.</p>
        <input type="hidden" name="product_form" value="1">
        @foreach ($groups as $group => $types)
            <div class="rounded-xl border border-slate-200 p-3">
                <p class="mb-2 font-semibold">{{ $group }}</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($types as $type)
                        <div class="flex min-w-0 items-center justify-between gap-2 rounded-lg bg-slate-50 px-2 py-1">
                            <label class="flex min-h-11 items-center gap-2 text-sm">
                                <input type="checkbox" name="product_types[]" value="{{ $type->value }}"
                                    @checked(is_array($selected) && in_array($type->value, $selected, true))
                                    class="size-5 shrink-0 rounded border-slate-400 focus-visible:outline-2 focus-visible:outline-blue-700">
                                {{ $type->label() }}
                            </label>
                            <input type="number" name="product_quantities[{{ $type->value }}]" min="1" max="2147483647" step="1"
                                aria-label="Số lượng dự kiến {{ $type->label() }}"
                                value="{{ is_array($quantities) && is_scalar($quantities[$type->value] ?? null) ? $quantities[$type->value] : '' }}"
                                class="w-20 shrink-0 rounded-lg border border-slate-300 bg-white p-2 text-sm">
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
        @foreach ($errors->get('product_classifications*') as $messages)
            @foreach ($messages as $message)
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @endforeach
        @endforeach
    </fieldset>
@endif
