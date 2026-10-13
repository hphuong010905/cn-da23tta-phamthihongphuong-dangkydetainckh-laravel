@props(['compact' => false])

<div {{ $attributes->class(['flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-950']) }} role="note">
    <x-prototype.icon name="info" class="mt-0.5 text-amber-700" />
    <p class="text-sm leading-6">
        @if ($compact)
            <strong class="font-semibold">Giao diện nguyên mẫu UI-01.</strong>
            Chỉ để xem thử. Vui lòng không nhập thông tin tài khoản thật.
        @else
            <strong class="font-semibold">Giao diện nguyên mẫu UI-02.</strong>
            Nội dung trang này là <strong class="font-semibold">dữ liệu minh họa</strong>, không phải thông tin nghiệp vụ thực tế.
        @endif
    </p>
</div>
