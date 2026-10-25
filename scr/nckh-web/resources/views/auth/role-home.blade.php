@extends('layouts.portal')

@section('title', 'Khu vực ' . $role->label())

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Khu vực nghiệp vụ</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $role->label() }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Bạn đã đăng nhập với tài khoản {{ auth()->user()->email }}. Chọn chức năng bên dưới để tiếp tục.</p>
        @if ($role === \App\Enums\UserRole::Student)
            <a href="{{ route('student.projects.index') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Hồ sơ đề tài của tôi</a>
        @endif
        @if ($role === \App\Enums\UserRole::Admin)
            <a href="{{ route('admin.lecturers.pending') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Xem giảng viên chờ xác nhận</a>
        @endif
    </div>
@endsection
