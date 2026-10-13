@extends('layouts.app')

@section('title', 'Đăng ký đề tài minh họa')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Không gian nghiên cứu</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">Đăng ký đề tài</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Thử nhập thông tin để xem bố cục biểu mẫu. Dữ liệu nhập chỉ hiển thị trong trình duyệt, không được gửi hoặc lưu.</p>
        </div>
        <a href="{{ route('prototype.projects') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors duration-150 hover:border-slate-400 hover:bg-slate-50">
            <x-prototype.icon name="arrow-left" class="size-4" />
            Quay lại danh sách hồ sơ
        </a>
    </div>

    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-4 text-amber-950" role="note">
        <x-prototype.icon name="info" class="mt-0.5 text-amber-700" />
        <div>
            <p class="text-sm font-semibold leading-6">Biểu mẫu minh họa – Chờ xác minh nghiệp vụ</p>
            <p class="mt-1 text-sm leading-6">Các trường dưới đây là giả định thiết kế, không phải biểu mẫu chính thức. Trang này không có chức năng nộp hoặc lưu nháp hồ sơ.</p>
        </div>
    </div>

    {{-- Deliberately no <form>, action, method, or submit button: these controls never send data. --}}
    <div class="mt-6 space-y-5" role="group" aria-label="Các trường đăng ký đề tài minh họa">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="project-information-title">
            <div class="mb-6 border-b border-slate-100 pb-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">01 · Nội dung tham khảo</p>
                <h2 id="project-information-title" class="mt-1 text-lg font-semibold text-slate-900">Thông tin đề tài</h2>
            </div>
            <div class="grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="preview-project-title" class="block text-sm font-semibold text-slate-700">Tên đề tài dự kiến</label>
                    <input id="preview-project-title" type="text" autocomplete="off" placeholder="Nhập tên đề tài để xem giao diện" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400">
                </div>
                <div class="md:col-span-2">
                    <label for="preview-project-field" class="block text-sm font-semibold text-slate-700">Lĩnh vực nghiên cứu dự kiến</label>
                    <input id="preview-project-field" type="text" autocomplete="off" placeholder="Nhập lĩnh vực tham khảo" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400">
                    <p class="mt-2 text-xs leading-5 text-slate-500">Chưa có danh mục lĩnh vực chính thức được xác minh.</p>
                </div>
                <div class="md:col-span-2">
                    <label for="preview-project-summary" class="block text-sm font-semibold text-slate-700">Mô tả / tóm tắt sơ bộ</label>
                    <textarea id="preview-project-summary" rows="5" placeholder="Phác thảo ý tưởng nghiên cứu để thử vùng nhập liệu" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400"></textarea>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="research-group-title">
            <div class="mb-6 border-b border-slate-100 pb-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">02 · Nội dung tham khảo</p>
                <h2 id="research-group-title" class="mt-1 text-lg font-semibold text-slate-900">Thông tin nhóm nghiên cứu</h2>
            </div>
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="preview-group-representative" class="block text-sm font-semibold text-slate-700">Người đại diện / chủ nhiệm dự kiến</label>
                    <input id="preview-group-representative" type="text" autocomplete="off" placeholder="Nhập tên dự kiến" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400">
                    <p class="mt-2 text-xs leading-5 text-slate-500">Vai trò và cách xác định người đại diện cần được xác minh.</p>
                </div>
                <div>
                    <label for="preview-group-members" class="block text-sm font-semibold text-slate-700">Danh sách thành viên dự kiến</label>
                    <textarea id="preview-group-members" rows="4" placeholder="Có thể nhập mỗi tên trên một dòng" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400"></textarea>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Không áp dụng giới hạn số thành viên trong bản nguyên mẫu.</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="lecturer-title">
            <div class="mb-6 border-b border-slate-100 pb-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">03 · Nội dung tham khảo</p>
                <h2 id="lecturer-title" class="mt-1 text-lg font-semibold text-slate-900">Thông tin giảng viên hướng dẫn</h2>
            </div>
            <label for="preview-lecturer" class="block text-sm font-semibold text-slate-700">Giảng viên hướng dẫn dự kiến</label>
            <input id="preview-lecturer" type="text" autocomplete="off" placeholder="Nhập tên giảng viên để xem giao diện" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base text-slate-900 placeholder:text-slate-400">
            <p class="mt-2 text-xs leading-5 text-slate-500">Chưa có thao tác chọn tài khoản hoặc xác nhận điện tử của giảng viên.</p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="proposal-file-title">
            <div class="mb-6 border-b border-slate-100 pb-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-teal-700">04 · Nội dung tham khảo</p>
                <h2 id="proposal-file-title" class="mt-1 text-lg font-semibold text-slate-900">Tập tin thuyết minh</h2>
            </div>
            <label for="preview-proposal-file" class="block text-sm font-semibold text-slate-700">Chọn tệp để xem tên tệp</label>
            <input id="preview-proposal-file" type="file" class="mt-2 block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:min-h-12 file:border-0 file:border-r file:border-slate-200 file:bg-slate-50 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-100">
            <p class="mt-2 text-xs leading-5 text-slate-500">Tệp chưa được tải lên hệ thống. Trình duyệt chỉ hiển thị tên tệp đã chọn; định dạng và thành phần hồ sơ cần được xác minh.</p>
        </section>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 sm:px-6">
        <p class="text-xs leading-5 text-slate-500">Chỉ xem thử giao diện · Không gửi, lưu nháp hoặc tải tệp lên máy chủ.</p>
        <a href="{{ route('prototype.projects') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-teal-700 transition-colors duration-150 hover:text-teal-900">
            <x-prototype.icon name="arrow-left" class="size-4" />
            Quay lại danh sách hồ sơ
        </a>
    </div>
@endsection
