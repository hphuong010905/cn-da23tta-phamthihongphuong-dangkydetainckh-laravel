@extends('layouts.portal')

@section('title', 'Thông tin cá nhân')

@section('content')
    <div class="mx-auto max-w-5xl">
        <h1 class="mb-5 font-bold text-site-footer">Thông tin cá nhân</h1>

        <div class="grid items-start gap-4 lg:grid-cols-2">
            <section aria-label="Thông tin tài khoản" class="portal-panel">
                <dl class="divide-y divide-slate-200">
                    <div class="grid gap-1 pb-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] sm:gap-3">
                        <dt class="font-semibold">Họ và tên</dt>
                        <dd class="text-slate-700">{{ $account->name }}</dd>
                    </div>
                    @if ($account->role === \App\Enums\UserRole::Student)
                        <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] sm:gap-3">
                            <dt class="font-semibold">Mã số sinh viên</dt>
                            <dd class="text-slate-700">{{ $account->student_code ?? 'Chưa cập nhật' }}</dd>
                        </div>
                        <div class="grid gap-1 pt-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] sm:gap-3">
                            <dt class="font-semibold">Lớp</dt>
                            <dd class="text-slate-700">{{ $account->class_name ?? 'Chưa cập nhật' }}</dd>
                        </div>
                    @else
                        <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] sm:gap-3">
                            <dt class="font-semibold">Email</dt>
                            <dd class="text-slate-700">{{ $account->email }}</dd>
                        </div>
                        <div class="grid gap-1 pt-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] sm:gap-3">
                            <dt class="font-semibold">Vai trò</dt>
                            <dd class="text-slate-700">{{ $account->role->label() }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section aria-labelledby="change-password-title" class="portal-panel">
                <h2 id="change-password-title" class="portal-section-title">Đổi mật khẩu</h2>
                @if ($account->passwordVersion() === null)
                    <p class="mt-2 text-slate-700" role="status">Tính năng đổi mật khẩu chưa sẵn sàng.</p>
                @else
                    <p class="mt-2 text-sm text-slate-600">Sau khi đổi mật khẩu, bạn sẽ cần đăng nhập lại.</p>
                    <form method="POST" action="{{ route('account.password.update') }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PATCH')
                        @foreach ([
                            'current_password' => ['Mật khẩu hiện tại', 'current-password', 'mật khẩu hiện tại'],
                            'password' => ['Mật khẩu mới', 'new-password', 'mật khẩu mới'],
                            'password_confirmation' => ['Xác nhận mật khẩu mới', 'new-password', 'mật khẩu xác nhận'],
                        ] as $field => [$label, $autocomplete, $toggleLabel])
                            <div>
                                <label for="{{ $field }}" class="portal-field">{{ $label }}</label>
                                <div class="relative mt-1">
                                    <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $autocomplete }}" required
                                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                                        class="block w-full rounded-lg border border-slate-300 bg-white py-2 ps-3 pe-12">
                                    <button type="button" hidden aria-controls="{{ $field }}" aria-label="Hiện {{ $toggleLabel }}"
                                        title="Hiện {{ $toggleLabel }}" data-password-visibility="{{ $toggleLabel }}"
                                        class="absolute inset-y-0 end-0 grid w-11 place-items-center rounded-e-lg text-slate-600 hover:bg-blue-50 hover:text-blue-800">
                                        <svg data-password-show-icon class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.6-6.5 10-6.5 10 6.5 10 6.5-3.6 6.5-10 6.5S2 12 2 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg data-password-hide-icon hidden class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m3 3 18 18M10.6 5.6a10.5 10.5 0 0 1 1.4-.1c6.4 0 10 6.5 10 6.5a15.6 15.6 0 0 1-3.2 3.8M6.4 7.7A17 17 0 0 0 2 12s3.6 6.5 10 6.5a11 11 0 0 0 4.1-.8" />
                                        </svg>
                                    </button>
                                </div>
                                @error($field)
                                    <p id="{{ $field }}-error" class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        <button type="submit" class="portal-button w-full sm:w-auto">Đổi mật khẩu</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
