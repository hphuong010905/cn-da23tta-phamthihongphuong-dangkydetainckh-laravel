@php
    $publicLinks = [
        ['label' => 'Trang chủ', 'href' => route('public.home'), 'route' => 'public.home'],
        ['label' => 'Đối tượng', 'href' => route('public.home').'#doi-tuong'],
        ['label' => 'Quy trình', 'href' => route('public.home').'#quy-trinh'],
        ['label' => 'Biểu mẫu', 'href' => route('templates.index'), 'route' => 'templates.index'],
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
            ['label' => 'Thống kê', 'route' => 'lecturer.statistics.index', 'active' => ['lecturer.statistics.*']],
        ] : [],
        \App\Enums\UserRole::SchoolStaff => [
            ['label' => 'Trang chủ', 'route' => 'app.school-staff', 'active' => ['app.school-staff']],
            ['label' => 'Hồ sơ đề tài', 'route' => 'school-staff.projects.index', 'active' => ['school-staff.projects.*']],
            ['label' => 'Thống kê', 'route' => 'staff.statistics.index', 'active' => ['staff.statistics.*']],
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

<header data-portal-header class="sticky top-0 z-40 border-b border-blue-950/20 bg-site-footer text-white">
    <div class="portal-container flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
        <x-site.brand :href="$user ? route('home') : route('public.home')" class="max-w-64 xl:max-w-72" inverse />

        @guest
            <nav aria-label="Điều hướng chính" class="hidden items-center gap-4 text-base font-medium text-blue-100 lg:flex">
                @foreach ($publicLinks as $link)
                    <a href="{{ $link['href'] }}" @if (isset($link['route']) && request()->routeIs($link['route'])) aria-current="page" @endif class="portal-nav-link -mx-1 inline-flex min-h-11 items-center px-1">{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="hidden items-center gap-2 lg:flex">
                <details class="relative">
                    <summary class="portal-button-secondary cursor-pointer gap-2 list-none [&::-webkit-details-marker]:hidden">Đăng ký <span aria-hidden="true">▾</span></summary>
                    <div class="absolute right-0 z-20 mt-2 w-52 rounded-xl border border-slate-200 bg-white p-2 text-site-footer shadow-lg">
                        <a href="{{ route('register.student') }}" @if (request()->routeIs('register.student')) aria-current="page" @endif class="portal-nav-link flex min-h-11 items-center px-3">Sinh viên</a>
                        <a href="{{ route('register.lecturer') }}" @if (request()->routeIs('register.lecturer')) aria-current="page" @endif class="portal-nav-link flex min-h-11 items-center px-3">Giảng viên</a>
                    </div>
                </details>
                <a href="{{ route('login') }}" class="portal-button bg-blue-100 text-blue-900 hover:bg-blue-50">Đăng nhập</a>
            </div>

            <details data-portal-menu class="w-full min-w-0 lg:hidden">
                <summary class="ml-auto flex min-h-11 w-fit cursor-pointer list-none items-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-site-footer hover:bg-blue-50 [&::-webkit-details-marker]:hidden">Menu <span aria-hidden="true" class="ml-1">☰</span></summary>
                <nav aria-label="Điều hướng trên thiết bị nhỏ" class="mt-3 max-h-[70dvh] w-full min-w-0 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3 text-site-footer shadow-sm">
                    @foreach ($publicLinks as $link)
                        <a href="{{ $link['href'] }}" @if (isset($link['route']) && request()->routeIs($link['route'])) aria-current="page" @endif class="portal-nav-link block px-3 py-3 font-medium">{{ $link['label'] }}</a>
                    @endforeach
                    <div class="mt-2 border-t border-slate-200 pt-2">
                        <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="portal-nav-link block px-3 py-3 text-sm font-semibold">Đăng nhập</a>
                        <a href="{{ route('register.student') }}" @if (request()->routeIs('register.student')) aria-current="page" @endif class="portal-nav-link block px-3 py-3 text-sm font-medium">Đăng ký sinh viên</a>
                        <a href="{{ route('register.lecturer') }}" @if (request()->routeIs('register.lecturer')) aria-current="page" @endif class="portal-nav-link block px-3 py-3 text-sm font-medium">Đăng ký giảng viên</a>
                    </div>
                </nav>
            </details>
        @else
            <div class="hidden min-w-0 flex-1 justify-center xl:flex">
                <x-site.portal-nav :items="$portalLinks" />
            </div>
            <div class="hidden min-w-0 items-center gap-3 text-sm text-blue-100 xl:flex">
                @if ($notificationEnabled)
                    <x-site.notification-bell :recent-notifications="$recentNotifications" :unread-count="$unreadNotificationCount" />
                @endif
                <details data-portal-account-menu class="group relative min-w-0">
                    <summary class="flex min-h-11 max-w-72 cursor-pointer list-none items-center gap-2 rounded-lg px-2 transition-colors hover:bg-white/10 group-open:bg-white/10 2xl:max-w-80 [&::-webkit-details-marker]:hidden" title="{{ $user->name }}">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-blue-100/15" aria-hidden="true">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="8" r="3.5" />
                                <path d="M5 20a7 7 0 0 1 14 0" />
                            </svg>
                        </span>
                        <span class="min-w-0 truncate">Xin chào, <span class="font-semibold text-white">{{ $user->name }}</span></span>
                        <svg class="size-4 shrink-0 text-blue-200 group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </summary>
                    <div class="absolute end-0 top-full z-30 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1.5 text-site-footer shadow-lg">
                        @if ($user->role)
                            <a href="{{ route('account.profile') }}" @if (request()->routeIs('account.profile')) aria-current="page" @endif
                                class="portal-nav-link flex min-h-11 items-center px-3 py-2 font-semibold">Thông tin cá nhân</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" @class(['mt-1 border-t border-slate-200 pt-1' => $user->role])>
                            @csrf
                            <button type="submit" class="portal-nav-link flex min-h-11 w-full items-center px-3 py-2 text-left font-medium">Đăng xuất</button>
                        </form>
                    </div>
                </details>
            </div>
            <div class="relative w-full min-w-0 xl:hidden">
                @if ($notificationEnabled)
                    <x-site.notification-bell :recent-notifications="$recentNotifications" :unread-count="$unreadNotificationCount" mobile />
                @endif
                <details class="w-full min-w-0">
                    <summary class="ml-auto flex min-h-11 w-fit cursor-pointer list-none items-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-site-footer hover:bg-blue-50 [&::-webkit-details-marker]:hidden">Menu <span aria-hidden="true" class="ml-1">☰</span></summary>
                    <div class="mt-3 max-h-[70dvh] w-full min-w-0 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <p class="break-words border-b border-slate-200 px-3 pb-3 text-sm text-slate-600">Xin chào, <span class="font-semibold text-slate-800">{{ $user->name }}</span></p>
                        <div class="space-y-1 py-2 text-site-footer">
                            @if ($user->role)
                                <a href="{{ route('account.profile') }}" @if (request()->routeIs('account.profile')) aria-current="page" @endif
                                    class="portal-nav-link flex min-h-11 items-center px-3 py-2 font-semibold">Thông tin cá nhân</a>
                            @endif
                            <x-site.portal-nav :items="$portalLinks" mobile />
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-200 pt-3">
                            @csrf
                            <button type="submit" class="portal-button w-full">Đăng xuất</button>
                        </form>
                    </div>
                </details>
            </div>
        @endguest
    </div>
</header>
