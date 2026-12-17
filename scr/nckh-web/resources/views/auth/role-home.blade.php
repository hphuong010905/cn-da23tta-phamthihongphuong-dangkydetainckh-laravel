@extends('layouts.portal')

@section('title', 'Khu vực ' . $role->label())

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Khu vực nghiệp vụ</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $role->label() }}</h1>
        <p class="mt-3 break-words text-sm leading-6 text-slate-600">Bạn đã đăng nhập với tài khoản {{ auth()->user()->email }}.</p>
        <p class="mt-2 text-sm leading-6 text-slate-600">Chọn chức năng bên dưới để tiếp tục.</p>
        @if ($role === \App\Enums\UserRole::Lecturer)
            <a href="{{ route('execution.supervised') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">Văn bản đề tài hướng dẫn</a>
        @endif
        @if ($role === \App\Enums\UserRole::Student)
            <a href="{{ route('student.projects.index') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Hồ sơ đề tài của tôi</a>
        @endif
        @if ($role === \App\Enums\UserRole::SchoolStaff)
            <a href="{{ route('school-staff.projects.index') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Hồ sơ đề tài NCKH</a>
            <a href="{{ route('progress.index') }}" class="mt-3 inline-flex w-full justify-center rounded-xl border border-blue-200 px-4 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50 sm:w-auto">Theo dõi tiến độ</a>
        @endif
        @if ($role === \App\Enums\UserRole::Admin)
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('admin.lecturers.pending') }}" class="inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Xem giảng viên chờ xác nhận</a>
                <a href="{{ route('admin.staff.index') }}" class="inline-flex w-full justify-center rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-50 sm:w-auto">Cán bộ NCKH</a>
            </div>
        @endif
    </div>
@endsection
