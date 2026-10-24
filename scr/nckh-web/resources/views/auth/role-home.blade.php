@extends('layouts.portal')

@section('title', 'Khu vực ' . $role->label())

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-700">Khu vực nghiệp vụ</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $role->label() }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Bạn đã đăng nhập với tài khoản {{ auth()->user()->email }}. Các chức năng nghiệp vụ của vai trò này sẽ được triển khai ở các module tiếp theo.</p>
        @if ($role === \App\Enums\UserRole::Admin)
            <a href="{{ route('admin.lecturers.pending') }}" class="mt-6 inline-flex rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white transition-colors hover:bg-slate-700">Xem giảng viên chờ xác nhận</a>
        @endif
    </div>
@endsection
