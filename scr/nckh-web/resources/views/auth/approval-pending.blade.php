@extends('layouts.portal')

@section('title', 'Chờ xác nhận tài khoản')

@section('content')
    <div class="mx-auto max-w-xl rounded-2xl border border-amber-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-amber-700">Tài khoản giảng viên</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Chờ quản trị viên xác nhận</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Email của bạn đã được xác minh. Quyền truy cập khu vực giảng viên sẽ có hiệu lực sau khi quản trị viên xác nhận tài khoản.</p>
    </div>
@endsection
