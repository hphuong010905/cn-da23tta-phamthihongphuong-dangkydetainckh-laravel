<footer id="lien-he" class="border-t border-blue-950/20 bg-site-footer text-white">
    <div class="portal-container grid gap-6 py-6 md:grid-cols-3">
        <div>
            <x-site.brand compact inverse />
            <p class="mt-2 text-sm text-blue-100">Đại học Trà Vinh</p>
        </div>
        <nav aria-label="Liên kết nhanh">
            <h2 class="font-semibold text-white">Liên kết nhanh</h2>
            <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-2 text-sm text-blue-100">
                <li><a href="{{ route('public.home') }}" @if (request()->routeIs('public.home')) aria-current="page" @endif class="portal-nav-link -mx-1 px-1">Trang chủ</a></li>
                <li><a href="{{ route('public.home') }}#quy-trinh" class="portal-nav-link -mx-1 px-1">Quy trình</a></li>
                <li><a href="{{ route('templates.index') }}" @if (request()->routeIs('templates.index')) aria-current="page" @endif class="portal-nav-link -mx-1 px-1">Biểu mẫu</a></li>
                @guest
                    <li><a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="portal-nav-link -mx-1 px-1">Đăng nhập</a></li>
                    <li><a href="{{ route('register.student') }}" @if (request()->routeIs('register.student')) aria-current="page" @endif class="portal-nav-link -mx-1 px-1">Đăng ký sinh viên</a></li>
                    <li><a href="{{ route('register.lecturer') }}" @if (request()->routeIs('register.lecturer')) aria-current="page" @endif class="portal-nav-link -mx-1 px-1">Đăng ký giảng viên</a></li>
                @else
                    <li><a href="{{ route('home') }}" class="portal-nav-link -mx-1 px-1">Khu vực của tôi</a></li>
                @endguest
            </ul>
        </nav>
        <div>
            <h2 class="font-semibold text-white">Hỗ trợ và liên hệ</h2>
            <address class="mt-2 space-y-1 text-sm leading-6 not-italic text-blue-100">
                <p class="font-semibold text-white">Ban Khoa học và Công nghệ</p>
                <p>Số 126, Nguyễn Thiện Thành, Phường Hòa Thuận, Tỉnh Vĩnh Long</p>
                <p>Email: <a href="mailto:khcn@tvu.edu.vn" class="hover:text-white hover:underline">khcn@tvu.edu.vn</a></p>
                <p>Điện thoại: <a href="tel:+842943855246" class="hover:text-white hover:underline">(+84).294.3855.246</a></p>
            </address>
        </div>
    </div>
    <div class="border-t border-white/15 px-4 py-3 text-center text-sm text-blue-100">© {{ now()->year }} Cổng Đăng ký NCKH Sinh viên</div>
</footer>
