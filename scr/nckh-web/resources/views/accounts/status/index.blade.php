@extends('layouts.portal')

@section('title', 'Trạng thái tài khoản')

@section('content')
    <h1 class="text-2xl font-bold text-site-footer sm:text-3xl">Trạng thái tài khoản</h1>

    @error('account')
        <p class="mt-4 rounded-xl bg-red-50 p-4 text-red-800" role="alert">{{ $message }}</p>
    @enderror

    <x-site.metrics :metrics="$metrics" class="mt-4" />

    @foreach (['email', 'q', 'role', 'activity', 'verification', 'approval', 'page'] as $filter)
        @error($filter)
            <p class="mt-4 rounded-xl bg-red-50 p-4 text-red-800" role="alert">{{ $message }}</p>
        @enderror
    @endforeach

    <form method="GET" action="{{ route('admin.accounts.index') }}" class="portal-panel mx-auto my-5 grid w-full max-w-5xl gap-3 md:grid-cols-3 md:items-end">
        <label class="portal-field">Tìm theo họ tên hoặc email
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" autocomplete="off">
        </label>
        @if ($email !== '')
            <label class="portal-field">Bộ lọc email hiện tại
                <input type="search" name="email" value="{{ $email }}" autocomplete="off">
            </label>
        @endif
        <label class="portal-field">Vai trò
            <select name="role">
                <option value="" @selected($role === '')>Tất cả vai trò</option>
                @foreach ($roles as $option)
                    <option value="{{ $option->value }}" @selected($role === $option->value)>{{ $option === \App\Enums\UserRole::SchoolStaff ? 'Cán bộ NCKH' : $option->label() }}</option>
                @endforeach
            </select>
        </label>
        @foreach (['activity' => ['Trạng thái tài khoản', ['active' => 'Đang hoạt động', 'locked' => 'Đã khóa']],
            'verification' => ['Xác minh email', ['verified' => 'Đã xác minh', 'unverified' => 'Chưa xác minh']],
            'approval' => ['Xác nhận giảng viên', ['approved' => 'Đã xác nhận', 'unapproved' => 'Chưa xác nhận']]] as $key => [$label, $options])
            <label class="portal-field">{{ $label }}
                <select name="{{ $key }}">
                    <option value="">Tất cả</option>
                    @foreach ($options as $value => $text)
                        <option value="{{ $value }}" @selected(($filters[$key] ?? null) === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <div class="flex flex-wrap items-end gap-2">
            <button class="portal-button">Tìm tài khoản</button>
            <a href="{{ route('admin.accounts.index') }}" class="portal-button-secondary">Đặt lại</a>
            <a href="{{ route('admin.accounts.export', \Illuminate\Support\Arr::except($filters, 'page')) }}" class="portal-button-secondary">Xuất XLSX</a>
        </div>
    </form>

    <div class="mb-6 grid items-start gap-3 xl:grid-cols-2">
        @forelse ($accounts as $account)
            <article class="portal-panel">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="portal-card-title">{{ $account->name }}</h2>
                        <p class="text-sm text-slate-600">{{ $account->email }} · {{ $account->role?->label() ?? 'Chưa cấp vai trò' }}</p>
                    </div>
                    <span @class(['portal-pill', 'bg-red-50 text-red-800' => $account->isLocked(), 'bg-green-50 text-green-800' => ! $account->isLocked()])>
                        {{ $account->isLocked() ? 'Đã khóa' : 'Đang hoạt động' }}
                    </span>
                </div>

                @if ($account->account_status_changed_at)
                    <p class="mt-2 text-sm text-slate-600">Cập nhật {{ $account->account_status_changed_at->format('H:i d/m/Y') }} · {{ $account->accountStatusChangedBy?->name }}</p>
                @endif

                @unless ($account->is(auth()->user()))
                    <details class="mt-2 border-t border-slate-200">
                        <summary class="min-h-11 cursor-pointer rounded-md py-3 font-semibold text-blue-800">{{ $account->isLocked() ? 'Mở khóa' : 'Khóa tài khoản' }}</summary>
                        <form method="POST" action="{{ route($account->isLocked() ? 'admin.accounts.unlock' : 'admin.accounts.lock', ['account' => $account] + $filters) }}" class="rounded-lg bg-slate-50 p-3">
                            @csrf
                            <p class="mb-2 text-sm">{{ $account->isLocked() ? 'Cho phép người dùng đăng nhập lại.' : 'Thu hồi phiên đăng nhập và chặn đăng nhập mới cho tài khoản này.' }}</p>
                            <button @class(['portal-button' => $account->isLocked(), 'portal-button-danger' => ! $account->isLocked()])>{{ $account->isLocked() ? 'Xác nhận mở khóa' : 'Xác nhận khóa' }}</button>
                        </form>
                    </details>
                @endunless
            </article>
        @empty
            <p class="portal-empty" role="status">Không tìm thấy tài khoản phù hợp.</p>
        @endforelse
    </div>
    {{ $accounts->links() }}
@endsection
