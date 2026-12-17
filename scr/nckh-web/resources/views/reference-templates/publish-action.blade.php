<form method="POST" action="{{ route('staff.templates.publish', $version) }}"
    onsubmit="return window.confirm('Công bố phiên bản này cho người dùng tải? Bản đang công bố sẽ ngừng công bố.')">
    @csrf
    <button class="inline-flex min-h-11 items-center rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white hover:bg-blue-700">
        Công bố phiên bản {{ $version->version_number }}
    </button>
</form>
