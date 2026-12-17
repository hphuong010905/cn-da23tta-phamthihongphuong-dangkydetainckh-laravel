@php
    $publicLinks = [
        ['label' => 'Trang chủ', 'href' => route('public.home')],
        ['label' => 'Giới thiệu', 'href' => route('public.home').'#gioi-thieu'],
        ['label' => 'Quy trình', 'href' => route('public.home').'#quy-trinh'],
        ['label' => 'Biểu mẫu', 'href' => route('templates.index')],
        ['label' => 'Liên hệ', 'href' => route('public.home').'#lien-he'],
    ];

    $user = auth()->user();
    $portalLinks = $user?->hasVerifiedEmail() ? match ($user->role) {
        \App\Enums\UserRole::Student => [
            ['label' => 'Trang chủ', 'route' => 'app.student', 'active' => ['app.student']],
            ['label' => 'Hồ sơ của tôi', 'route' => 'student.projects.index', 'active' => ['student.projects.index', 'student.projects.show', 'student.projects.documents.*', 'student.projects.revisions.*']],
            ...($canRegisterProject ? [['label' => 'Đăng ký đề tài', 'route' => 'student.projects.create', 'active' => ['student.projects.create']]] : []),
        ],
        \App\Enums\UserRole::Lecturer => $user->approved_at ? [
            ['label' => 'Trang chủ', 'route' => 'app.lecturer', 'active' => ['app.lecturer']],
        ] : [],
        \App\Enums\UserRole::SchoolStaff => [
            ['label' => 'Trang chủ', 'route' => 'app.school-staff', 'active' => ['app.school-staff']],
            ['label' => 'Hồ sơ đề tài', 'route' => 'school-staff.projects.index', 'active' => ['school-staff.projects.*']],
            ['label' => 'Quản lý biểu mẫu', 'route' => 'staff.templates.index', 'active' => ['staff.templates.*']],
        ],
        \App\Enums\UserRole::Admin => [
            ['label' => 'Trang chủ', 'route' => 'app.admin', 'active' => ['app.admin']],
            ['label' => 'Giảng viên chờ xác nhận', 'route' => 'admin.lecturers.pending', 'active' => ['admin.lecturers.pending']],
            ['label' => 'Cán bộ NCKH', 'route' => 'admin.staff.index', 'active' => ['admin.staff.*']],
            ['label' => 'Trạng thái tài khoản', 'route' => 'admin.accounts.index', 'active' => ['admin.accounts.*']],
        ],
        default => [],
    } : [];
@endphp

<header class="border-b border-slate-200 bg-site-header">
    <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center justify-between gap-x-5 gap-y-3 px-4 py-3.5 sm:px-6 lg:px-8">
        <x-site.brand :href="$user ? route('home') : route('public.home')" class="max-w-64 xl:max-w-none" />

        @guest
            <nav aria-label="Điều hướng chính" class="hidden items-center gap-5 text-sm font-medium lg:flex">
                @foreach ($publicLinks as $link)
                    <a href="{{ $link['href'] }}" class="rounded-md text-site-footer transition-colors hover:text-blue-700 hover:underline">{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="hidden items-center gap-2 lg:flex">
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-lg border border-blue-200 bg-white px-3 py-2.5 text-sm font-semibold text-site-footer transition-colors hover:border-blue-300 hover:bg-blue-50 [&::-webkit-details-marker]:hidden">Đăng ký <span aria-hidden="true"></span></summary>
                    <div class="absolute right-0 z-20 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                        <a href="{{ route('register.student') }}" class="block rounded-lg px-3 py-2 text-sm text-site-footer hover:bg-blue-50 hover:text-blue-700">Sinh viên</a>
                        <a href="{{ route('register.lecturer') }}" class="block rounded-lg px-3 py-2 text-sm text-site-footer hover:bg-blue-50 hover:text-blue-700">Giảng viên</a>
                    </div>
                </details>
                <a href="{{ route('login') }}" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">Đăng nhập</a>
            </div>

            <details class="w-full min-w-0 lg:hidden">
                <summary class="ml-auto flex min-h-11 w-fit cursor-pointer list-none items-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-site-footer hover:bg-blue-50 [&::-webkit-details-marker]:hidden">Menu <span aria-hidden="true" class="ml-1">☰</span></summary>
                <nav aria-label="Điều hướng trên thiết bị nhỏ" class="mt-3 max-h-[70dvh] w-full min-w-0 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                    @foreach ($publicLinks as $link)
                        <a href="{{ $link['href'] }}" class="block rounded-lg px-3 py-3 text-sm font-medium text-site-footer hover:bg-blue-50 hover:text-blue-700">{{ $link['label'] }}</a>
                    @endforeach
                    <div class="mt-2 border-t border-slate-200 pt-2">
                        <a href="{{ route('login') }}" class="block rounded-lg px-3 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50">Đăng nhập</a>
                        <a href="{{ route('register.student') }}" class="block rounded-lg px-3 py-3 text-sm font-medium text-site-footer hover:bg-blue-50">Đăng ký sinh viên</a>
                        <a href="{{ route('register.lecturer') }}" class="block rounded-lg px-3 py-3 text-sm font-medium text-site-footer hover:bg-blue-50">Đăng ký giảng viên</a>
                    </div>
                </nav>
            </details>
        @else
            <div class="hidden min-w-0 flex-1 justify-center xl:flex">
                <x-site.portal-nav :items="$portalLinks" />
            </div>
            <div class="hidden min-w-0 items-center gap-3 text-sm xl:flex">
                @if ($notificationEnabled)
                    <x-site.notification-bell :recent-notifications="$recentNotifications" :unread-count="$unreadNotificationCount" />
                @endif
                <p class="min-w-0 max-w-60 truncate whitespace-nowrap text-slate-600" title="{{ $user->name }}">Xin chào, <span class="font-semibold text-slate-800">{{ $user->name }}</span></p>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white transition-colors hover:bg-blue-700">Đăng xuất</button>
                </form>
            </div>
            <div class="relative w-full min-w-0 xl:hidden">
                @if ($notificationEnabled)
                    <x-site.notification-bell :recent-notifications="$recentNotifications" :unread-count="$unreadNotificationCount" mobile />
                @endif
                <details class="w-full min-w-0">
                    <summary class="ml-auto flex min-h-11 w-fit cursor-pointer list-none items-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-site-footer hover:bg-blue-50 [&::-webkit-details-marker]:hidden">Menu <span aria-hidden="true" class="ml-1">☰</span></summary>
                    <div class="mt-3 max-h-[70dvh] w-full min-w-0 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <p class="break-words border-b border-slate-200 px-3 pb-3 text-sm text-slate-600">Xin chào, <span class="font-semibold text-slate-800">{{ $user->name }}</span></p>
                        <div class="py-2"><x-site.portal-nav :items="$portalLinks" mobile /></div>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 pt-3">
                            @csrf
                            <button type="submit" class="min-h-11 w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">Đăng xuất</button>
                        </form>
                    </div>
                </details>
            </div>
        @endguest
    </div>
</header>
