@extends('layouts.portal')

@section('title', 'Trạng thái tài khoản')

@section('content')
    <h1 class="text-2xl font-bold text-site-footer sm:text-3xl">Trạng thái tài khoản</h1>

    @error('account')
        <p class="mt-4 rounded-xl bg-red-50 p-4 text-red-800" role="alert">{{ $message }}</p>
    @enderror

    @foreach (['email', 'role', 'page'] as $filter)
        @error($filter)
            <p class="mt-4 rounded-xl bg-red-50 p-4 text-red-800" role="alert">{{ $message }}</p>
        @enderror
    @endforeach

    <form method="GET" action="{{ route('admin.accounts.index') }}" class="my-5 flex flex-wrap items-end justify-center gap-3">
        <label class="block w-full min-w-0 max-w-sm text-sm font-medium">Tìm theo email
            <input type="search" name="email" value="{{ $email }}" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
        </label>
        <label class="block w-full min-w-0 max-w-sm text-sm font-medium sm:w-auto">Vai trò
            <select name="role" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                <option value="" @selected($role === '')>Tất cả vai trò</option>
                @foreach ($roles as $option)
                    <option value="{{ $option->value }}" @selected($role === $option->value)>{{ $option === \App\Enums\UserRole::SchoolStaff ? 'Cán bộ NCKH' : $option->label() }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex flex-wrap gap-2">
            <button class="min-h-11 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Tìm tài khoản</button>
            <a href="{{ route('admin.accounts.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Đặt lại</a>
        </div>
    </form>

    <div class="mb-6 space-y-3">
        @forelse ($accounts as $account)
            <article class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 [overflow-wrap:anywhere] sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ $account->name }}</h2>
                        <p class="text-sm text-slate-600">{{ $account->email }} · {{ $account->role?->label() ?? 'Chưa cấp vai trò' }}</p>
                    </div>
                    <span @class(['rounded-lg px-2 py-1 text-sm font-medium', 'bg-red-50 text-red-800' => $account->isLocked(), 'bg-green-50 text-green-800' => ! $account->isLocked()])>
                        {{ $account->isLocked() ? 'Đã khóa' : 'Đang hoạt động' }}
                    </span>
                </div>

                @if ($account->account_status_changed_at)
                    <p class="mt-2 text-sm text-slate-600">Cập nhật {{ $account->account_status_changed_at->format('H:i d/m/Y') }} · {{ $account->accountStatusChangedBy->name }}</p>
                @endif

                @unless ($account->is(auth()->user()))
                    <details class="mt-2">
                        <summary class="min-h-11 cursor-pointer py-3 text-sm font-semibold text-blue-700">{{ $account->isLocked() ? 'Mở khóa' : 'Khóa tài khoản' }}</summary>
                        <form method="POST" action="{{ route($account->isLocked() ? 'admin.accounts.unlock' : 'admin.accounts.lock', ['account' => $account] + $filters) }}" class="rounded-lg bg-slate-50 p-3">
                            @csrf
                            <p class="mb-2 text-sm">{{ $account->isLocked() ? 'Cho phép người dùng đăng nhập lại.' : 'Thu hồi phiên đăng nhập và chặn đăng nhập mới cho tài khoản này.' }}</p>
                            <button class="min-h-11 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">{{ $account->isLocked() ? 'Xác nhận mở khóa' : 'Xác nhận khóa' }}</button>
                        </form>
                    </details>
                @endunless
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white p-4 text-slate-600" role="status">Không tìm thấy tài khoản phù hợp.</p>
        @endforelse
    </div>
    {{ $accounts->links() }}
@endsection
