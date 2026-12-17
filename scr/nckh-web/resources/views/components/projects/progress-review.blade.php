@props(['action', 'label' => 'Xác nhận'])

<form method="POST" action="{{ $action }}" class="mt-3 flex flex-wrap gap-2 border-t border-slate-200 pt-3">
    @csrf
    <label class="w-full text-sm font-semibold">Nhận xét hoặc lý do trả lại
        <textarea name="feedback" rows="2" maxlength="5000" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 font-normal"></textarea>
    </label>
    <button name="outcome" value="confirmed" class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">{{ $label }}</button>
    <button name="outcome" value="returned" class="rounded-lg border border-amber-500 px-3 py-2 text-sm font-semibold text-amber-900">Trả lại</button>
</form>
