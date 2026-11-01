@extends('layouts.portal')

@section('title', 'Cấp tài khoản cán bộ NCKH')

@section('content')
    <div class="mx-auto max-w-xl">
        <a href="{{ route('admin.staff.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Quay lại danh sách</a>
        <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Quản trị tài khoản</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Cấp tài khoản cán bộ NCKH</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Tài khoản cần xác minh email trước khi truy cập khu vực cán bộ.</p>

            <form method="POST" action="{{ route('admin.staff.store') }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-800">Họ và tên</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="255" @error('name') aria-invalid="true" @enderror class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-800">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" @error('email') aria-invalid="true" @enderror class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-800">Mật khẩu ban đầu</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" @enderror class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-800">Xác nhận mật khẩu</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                </div>
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">Cấp tài khoản</button>
            </form>
        </div>
    </div>
@endsection
