<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto grid w-full max-w-7xl gap-7 px-4 py-7 text-sm sm:grid-cols-2 sm:px-6 lg:grid-cols-3 lg:px-8">
        <div>
            <x-site.brand compact />
            <p class="mt-2 text-slate-600">Đại học Trà Vinh</p>
        </div>
        <nav aria-label="Liên kết nhanh">
            <h2 class="font-semibold text-slate-800">Liên kết nhanh</h2>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-2 text-slate-600">
                <a href="{{ route('public.home') }}" class="hover:text-blue-700">Trang chủ</a>
                <a href="{{ route('public.home').'#bieu-mau' }}" class="hover:text-blue-700">Biểu mẫu</a>
                @guest
                    <a href="{{ route('login') }}" class="hover:text-blue-700">Đăng nhập</a>
                    <a href="{{ route('register.student') }}" class="hover:text-blue-700">Đăng ký sinh viên</a>
                    <a href="{{ route('register.lecturer') }}" class="hover:text-blue-700">Đăng ký giảng viên</a>
                @else
                    <a href="{{ route('home') }}" class="hover:text-blue-700">Khu vực của tôi</a>
                @endguest
            </div>
        </nav>
        <div>
            <h2 class="font-semibold text-slate-800">Hỗ trợ</h2>
            <p class="mt-2 leading-6 text-slate-600">Thông tin liên hệ hỗ trợ sẽ được cập nhật theo đơn vị phụ trách.</p>
        </div>
    </div>
    <div class="border-t border-slate-100 px-4 py-3 text-center text-xs text-slate-500">© {{ now()->year }} Cổng đăng ký NCKH sinh viên.</div>
</footer>
