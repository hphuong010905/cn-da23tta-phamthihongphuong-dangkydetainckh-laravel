@extends('layouts.portal')

@section('title', 'Đăng nhập')

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-700">Tài khoản hệ thống</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Đăng nhập</h1>
        <p class="mt-2 text-sm text-slate-600">Sử dụng email và mật khẩu đã đăng ký hoặc được cấp nội bộ.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-base focus:border-teal-600 focus:outline-2 focus:outline-teal-600">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium">Mật khẩu</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-base focus:border-teal-600 focus:outline-2 focus:outline-teal-600">
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-teal-700"> Ghi nhớ đăng nhập
            </label>
            <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white transition-colors hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">Đăng nhập</button>
        </form>
        <div class="mt-6 border-t border-slate-200 pt-5 text-sm text-slate-600">
            <p>Chưa có tài khoản?</p>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2 font-semibold text-teal-700">
                <a href="{{ route('register.student') }}" class="hover:underline">Đăng ký sinh viên</a>
                <a href="{{ route('register.lecturer') }}" class="hover:underline">Đăng ký giảng viên</a>
            </div>
        </div>
    </div>
@endsection
