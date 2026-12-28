@props(['selected' => null])

<label class="portal-field">Loại sản phẩm
    <select name="product">
        <option value="">Tất cả loại</option>
        @foreach (collect(\App\Enums\ResearchProductType::cases())->groupBy(fn ($type) => $type->group()) as $group => $types)
            <optgroup label="{{ $group }}">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected($selected === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </optgroup>
        @endforeach
        <option value="unclassified" @selected($selected === 'unclassified')>Chưa phân loại</option>
    </select>
</label>
