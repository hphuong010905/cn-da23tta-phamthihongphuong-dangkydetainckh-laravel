@php
    $restoringInput = old('_template_form') === $formKey;
    $fieldValue = function (string $field) use ($restoringInput, $draft): ?string {
        $value = $restoringInput ? old($field, $draft?->{$field}) : $draft?->{$field};

        return is_string($value) ? $value : null;
    };
@endphp
<input type="hidden" name="_template_form" value="{{ $formKey }}">
<label class="min-w-0 text-sm font-medium">Mã biểu mẫu
    <input name="template_code" value="{{ $fieldValue('template_code') }}" required maxlength="50" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
</label>
<label class="min-w-0 text-sm font-medium">Tên biểu mẫu
    <input name="template_name" value="{{ $fieldValue('template_name') }}" required maxlength="255" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
</label>
<label class="min-w-0 text-sm font-medium">Danh mục
    <input name="category" value="{{ $fieldValue('category') }}" required maxlength="40" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
</label>
<label class="min-w-0 text-sm font-medium">{{ $draft ? 'Tệp mới (tùy chọn)' : 'Tệp biểu mẫu' }}
    <input type="file" name="file" @required($draft === null) accept=".pdf,.docx" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
    <span class="mt-1 block text-xs text-slate-600">PDF hoặc DOCX, tối đa 10 MiB. @if ($draft) Tệp mới được lưu thành phiên bản chờ công bố. @endif</span>
</label>
<label class="min-w-0 text-sm font-medium sm:col-span-2">Mô tả
    <textarea name="description" rows="3" maxlength="3000" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">{{ $fieldValue('description') }}</textarea>
</label>
