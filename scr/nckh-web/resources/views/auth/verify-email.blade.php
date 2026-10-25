@extends('layouts.portal')

@section('title', 'Xác minh email')

@section('content')
    <div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Bảo vệ tài khoản</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Xác minh email</h1>
        <p class="mt-3 break-words text-sm leading-6 text-slate-600">Chúng tôi đã gửi liên kết xác minh tới <strong>{{ auth()->user()->email }}</strong>. Vui lòng mở liên kết trong email trước khi truy cập khu vực nghiệp vụ.</p>
        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Gửi lại email xác minh</button>
        </form>
    </div>
@endsection
