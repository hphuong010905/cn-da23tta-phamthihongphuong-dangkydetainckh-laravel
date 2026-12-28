@extends('layouts.portal')

@section('title', 'Đăng ký ' . $role->label())

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Đăng ký tài khoản</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $role->label() }}</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Email cần thuộc {{ $role === \App\Enums\UserRole::Student ? '@st.tvu.edu.vn' : '@tvu.edu.vn' }}. Sau khi đăng ký, hãy xác minh email. Tài khoản giảng viên cần được quản trị viên xác nhận trước khi truy cập khu vực nghiệp vụ.</p>

        <form method="POST" action="{{ $role === \App\Enums\UserRole::Student ? route('register.student.store') : route('register.lecturer.store') }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="name" class="block text-sm font-medium">Họ và tên</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required maxlength="255" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            @if ($role === \App\Enums\UserRole::Student)
                <div>
                    <label for="student_code" class="block text-sm font-medium">Mã số sinh viên</label>
                    <input id="student_code" name="student_code" type="text" value="{{ is_string(old('student_code')) ? old('student_code') : '' }}" required maxlength="50" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    @error('student_code') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="class_name" class="block text-sm font-medium">Lớp</label>
                    <input id="class_name" name="class_name" type="text" value="{{ is_string(old('class_name')) ? old('class_name') : '' }}" required maxlength="255" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    @error('class_name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            @endif
            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium">Mật khẩu</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium">Nhập lại mật khẩu</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
            </div>
            @foreach (['role', 'approved_at', 'approved_by_user_id', 'email_verified_at'] as $protectedField)
                @error($protectedField) <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            @endforeach
            @if ($role === \App\Enums\UserRole::Lecturer)
                @error('student_code') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
                @error('class_name') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
            @endif
            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">Tạo tài khoản</button>
        </form>
        <p class="mt-5 text-sm text-slate-600"><a href="{{ route('login') }}" class="font-semibold text-blue-700 hover:underline">Quay lại đăng nhập</a></p>
    </div>
@endsection
