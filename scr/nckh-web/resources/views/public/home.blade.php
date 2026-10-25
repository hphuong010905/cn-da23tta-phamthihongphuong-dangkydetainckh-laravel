@extends('layouts.portal')

@section('title', 'Trang chủ')

@section('content')
    <div class="space-y-12">
        <section class="relative isolate overflow-hidden rounded-2xl border border-slate-200 bg-slate-900 bg-cover bg-center p-4 shadow-sm sm:p-6 lg:p-8" style="background-image: url('{{ asset('images/tvu-campus.png') }}')">
            <div class="pointer-events-none absolute inset-0 bg-blue-950/25" aria-hidden="true"></div>
            <div class="relative max-w-3xl rounded-xl bg-slate-950/70 p-5 sm:p-6">
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Trường Đại học Trà Vinh · Nghiên cứu khoa học sinh viên</p>
                <h1 class="mt-3 max-w-3xl break-words text-3xl font-bold leading-tight text-white">Cổng Đăng ký NCKH Sinh viên</h1>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-100">Hỗ trợ sinh viên đăng ký, nộp hồ sơ đề tài nghiên cứu khoa học và tra cứu hồ sơ đã gửi. Các chức năng theo dõi xử lý sẽ được bổ sung theo từng giai đoạn triển khai.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('home') }}" class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Vào khu vực của tôi</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Đăng nhập</a>
                        <a href="{{ route('register.student') }}" class="inline-flex w-full justify-center rounded-lg border border-white bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-50 sm:w-auto">Đăng ký tài khoản</a>
                    @endauth
                    <a href="#quy-trinh" class="inline-flex w-full justify-center rounded-lg border border-white/70 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-white/15 sm:w-auto">Xem quy trình</a>
                </div>
                @guest
                    <p class="mt-4 text-sm text-slate-100">Giảng viên có thể <a href="{{ route('register.lecturer') }}" class="font-semibold text-white underline underline-offset-2">đăng ký tài khoản tại đây</a>.</p>
                @endguest
            </div>
        </section>

        <section id="gioi-thieu" class="scroll-mt-8">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Giới thiệu</p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900">Một nơi để bắt đầu hồ sơ đề tài</h2>
                <p class="mt-3 text-base leading-7 text-slate-600">Cổng tập trung việc đăng ký đề tài NCKH của sinh viên. Sinh viên có thể gửi thông tin đề tài, nhóm nghiên cứu, giảng viên hướng dẫn và tệp thuyết minh; sau đó tra cứu hồ sơ của mình. Hệ thống hướng đến hỗ trợ theo dõi các bước xử lý tiếp theo khi những chức năng đó được triển khai.</p>
            </div>
        </section>

        <section id="doi-tuong" class="scroll-mt-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Đối tượng sử dụng</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Dành cho các vai trò trong hệ thống</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Sinh viên</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Đăng ký tài khoản, gửi hồ sơ đề tài và xem lại hồ sơ đã gửi.</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Giảng viên</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Đăng ký và xác minh email; khu vực giảng viên khả dụng sau khi tài khoản được quản trị viên xác nhận.</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-slate-900">Cán bộ và quản trị</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Truy cập bằng tài khoản được cấp. Quản trị viên hiện có thể xác nhận tài khoản giảng viên đủ điều kiện.</p>
                </article>
            </div>
        </section>

        <section id="quy-trinh" class="scroll-mt-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hướng dẫn sử dụng</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Quy trình đăng ký trên Cổng</h2>
            <ol class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="text-sm font-bold text-blue-700">01</span><h3 class="mt-2 font-semibold text-slate-900">Tạo tài khoản</h3><p class="mt-2 text-sm leading-6 text-slate-600">Đăng ký bằng email phù hợp hoặc đăng nhập nếu đã có tài khoản.</p></li>
                <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="text-sm font-bold text-blue-700">02</span><h3 class="mt-2 font-semibold text-slate-900">Xác minh email</h3><p class="mt-2 text-sm leading-6 text-slate-600">Hoàn tất xác minh; tài khoản giảng viên còn cần được quản trị viên xác nhận.</p></li>
                <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="text-sm font-bold text-blue-700">03</span><h3 class="mt-2 font-semibold text-slate-900">Chuẩn bị hồ sơ</h3><p class="mt-2 text-sm leading-6 text-slate-600">Nhập tên đề tài, thành viên, giảng viên hướng dẫn và chọn tệp thuyết minh.</p></li>
                <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><span class="text-sm font-bold text-blue-700">04</span><h3 class="mt-2 font-semibold text-slate-900">Gửi và tra cứu</h3><p class="mt-2 text-sm leading-6 text-slate-600">Gửi hồ sơ trực tiếp, sau đó xem hồ sơ và trạng thái hiện có trong khu vực sinh viên.</p></li>
            </ol>
            <p class="mt-4 text-xs leading-5 text-slate-500">Các bước hiển thị nhằm hỗ trợ sử dụng Cổng và có thể được điều chỉnh theo quy định, kế hoạch hoặc hướng dẫn hiện hành.</p>
        </section>

        <section id="bieu-mau" class="scroll-mt-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Tài liệu</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Biểu mẫu và tài liệu liên quan</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">Tệp biểu mẫu chính thức chưa được công bố trên Cổng. Danh sách dưới đây cho biết các mục sẽ được cập nhật.</p>
            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach (['Mẫu thuyết minh đề tài', 'Hướng dẫn chuẩn bị hồ sơ', 'Các biểu mẫu liên quan'] as $documentTitle)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="font-semibold text-slate-900">{{ $documentTitle }}</h3>
                        <p class="mt-3 text-sm text-slate-500">Đang cập nhật</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="luu-y-title" class="rounded-2xl border border-blue-200 bg-blue-50 p-6 sm:p-7">
            <h2 id="luu-y-title" class="text-xl font-semibold text-slate-900">Lưu ý khi đăng ký</h2>
            <ul class="mt-3 list-inside list-disc space-y-2 text-sm leading-6 text-slate-700">
                <li>Sinh viên đăng ký bằng email <strong>@st.tvu.edu.vn</strong>.</li>
                <li>Giảng viên hướng dẫn cần có tài khoản đã xác minh email và được quản trị viên xác nhận.</li>
                <li>Tệp thuyết minh hiện chấp nhận PDF hoặc DOCX, tối đa 10 MiB.</li>
            </ul>
        </section>

        <section id="lien-he" class="scroll-mt-8 border-t border-slate-200 pt-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hỗ trợ</p>
            <h2 class="mt-2 text-2xl font-bold text-slate-900">Liên hệ hỗ trợ</h2>
            <p class="mt-3 text-sm font-semibold text-slate-800">Trường Đại học Trà Vinh</p>
            <p class="mt-1 text-sm leading-6 text-slate-600">Thông tin liên hệ hỗ trợ sẽ được cập nhật theo đơn vị phụ trách.</p>
        </section>
    </div>
@endsection
