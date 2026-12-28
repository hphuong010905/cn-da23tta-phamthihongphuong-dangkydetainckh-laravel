@extends('layouts.portal')

@section('title', 'Trang chủ')

@section('content')
    <div class="space-y-8 lg:space-y-10">
        <section id="gioi-thieu" class="portal-hero relative isolate scroll-mt-6 overflow-hidden rounded-2xl bg-site-footer bg-cover bg-[position:60%_center] px-5 py-9 sm:px-9 sm:py-12 lg:px-12 lg:py-14" style="background-image: url('{{ asset('images/tvu-campus.png') }}')">
            <div class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-r from-slate-950/95 via-slate-950/75 to-slate-950/60 lg:to-blue-950/20" aria-hidden="true"></div>
            <h1 class="max-w-3xl font-bold text-balance text-white">Cổng Đăng ký NCKH Sinh viên</h1>
            <p class="mt-3 max-w-xl leading-7 text-white">Hỗ trợ sinh viên đăng ký đề tài nghiên cứu khoa học, theo dõi quá trình xét duyệt, thực hiện, báo cáo tiến độ và nghiệm thu đề tài trực tuyến.</p>
        </section>

        <section id="doi-tuong" class="scroll-mt-6" aria-labelledby="doi-tuong-title">
            <h2 id="doi-tuong-title" class="portal-section-title">Đối tượng sử dụng</h2>
            <div class="mt-4 grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <article class="portal-panel">
                    <h3 class="portal-card-title">Sinh viên</h3>
                    <p class="mt-2 text-slate-700">Đăng ký, nộp hồ sơ, theo dõi đề tài và nộp báo cáo tiến độ theo quyền.</p>
                </article>
                <article class="portal-panel">
                    <h3 class="portal-card-title">Giảng viên</h3>
                    <p class="mt-2 text-slate-700">Hướng dẫn, xác nhận kế hoạch, nhận xét và theo dõi tiến độ của đề tài được giao hướng dẫn.</p>
                </article>
                <article class="portal-panel">
                    <h3 class="portal-card-title">Cán bộ NCKH</h3>
                    <p class="mt-2 text-slate-700">Tiếp nhận hồ sơ, ghi nhận và công bố kết quả, quản lý văn bản, tiến độ, gia hạn, nghiệm thu và biểu mẫu.</p>
                </article>
                <article class="portal-panel">
                    <h3 class="portal-card-title">Quản trị viên</h3>
                    <p class="mt-2 text-slate-700">Xác nhận tài khoản giảng viên, cấp tài khoản cán bộ NCKH và quản lý trạng thái tài khoản.</p>
                </article>
            </div>
        </section>

        <section id="quy-trinh" class="scroll-mt-6" aria-labelledby="quy-trinh-title">
            <h2 id="quy-trinh-title" class="portal-section-title">Quy trình nghiên cứu khoa học</h2>
            <p class="mt-2 max-w-4xl text-slate-700">Đây là luồng chính của đề tài. Trường hợp không đạt, gia hạn hoặc cần xử lý khác tuân theo quy tắc của từng giai đoạn.</p>
            <ol class="mt-4 grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 md:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['Đăng ký và xác minh', 'Tạo tài khoản và xác minh email để sử dụng khu vực nghiệp vụ.'],
                    ['Chuẩn bị và nộp hồ sơ', 'Nhập thông tin đề tài, nhóm, giảng viên hướng dẫn và tải lên tệp thuyết minh.'],
                    ['Tiếp nhận và thẩm định', 'Cán bộ tiếp nhận hồ sơ, lập lịch thẩm định và công bố kết quả hội đồng.'],
                    ['Hoàn thiện sau xét duyệt', 'Nộp lại thuyết minh theo yêu cầu đã công bố, nếu có.'],
                    ['Xác nhận cho phép thực hiện', 'Cán bộ ghi nhận quyết định, hợp đồng và kiểm tra căn cứ trước khi xác nhận.'],
                    ['Thực hiện và báo cáo tiến độ', 'Thực hiện theo kế hoạch đã xác nhận và nộp báo cáo theo kỳ.'],
                    ['Nghiệm thu và hoàn thiện sản phẩm', 'Nộp hồ sơ nghiệm thu và hoàn thiện sản phẩm theo kết quả được công bố.'],
                    ['Xác nhận kết thúc đề tài', 'Cán bộ kiểm tra căn cứ và xác nhận kết thúc đề tài.'],
                ] as [$step, $summary])
                    <li class="flex min-w-0 gap-3 bg-white p-4 sm:p-5">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-800" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="portal-card-title">{{ $step }}</h3>
                            <p class="mt-1 text-slate-700">{{ $summary }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid items-start gap-4 lg:grid-cols-2">
            <section id="bieu-mau" class="portal-panel scroll-mt-6" aria-labelledby="bieu-mau-title">
                <h2 id="bieu-mau-title" class="portal-section-title">Biểu mẫu</h2>
                <p class="mt-2 text-slate-700">Danh mục cung cấp các phiên bản biểu mẫu đang được công bố.</p>
                <a href="{{ route('templates.index') }}" class="portal-button-secondary mt-3">Xem biểu mẫu</a>
            </section>
            <section id="luu-y" class="scroll-mt-6 rounded-2xl border border-blue-200 bg-blue-50 p-4 sm:p-5" aria-labelledby="luu-y-title">
                <h2 id="luu-y-title" class="portal-section-title">Lưu ý khi đăng ký</h2>
                <ul class="mt-2 list-disc space-y-2 ps-5 text-slate-800">
                    <li>Sinh viên đăng ký bằng email <strong>@st.tvu.edu.vn</strong> và xác minh email trước khi gửi hồ sơ.</li>
                    <li>Sinh viên đang làm chủ nhiệm một đề tài chưa kết thúc chỉ có thể đăng ký đề tài mới sau khi đề tài đó kết thúc.</li>
                    <li>Giảng viên hướng dẫn cần có tài khoản đã xác minh email và được quản trị viên xác nhận.</li>
                    <li>Nộp một tệp thuyết minh PDF hoặc DOCX, tối đa 10 MiB. Hồ sơ được gửi trực tiếp, không có bản nháp.</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
