@props(['action', 'message'])

<form method="POST" action="{{ $action }}" data-release-confirmation="{{ $message }}" onsubmit="return window.confirm(this.dataset.releaseConfirmation)" class="mt-3 space-y-2 border-t border-slate-200 pt-3">
    @csrf
    <label class="flex items-start gap-2 text-sm">
        <input name="confirm_release" value="1" type="checkbox" class="mt-1" required>
        <span>Tôi xác nhận tệp này được phép cung cấp cho chủ nhiệm và giảng viên hướng dẫn của đề tài.</span>
    </label>
    <p class="text-sm text-slate-600">{{ $message }}</p>
    <button class="rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700">Công bố cho đề tài này</button>
</form>
