@extends('layouts.portal')

@section('title', 'Xác minh email')

@section('content')
    <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-700">Bảo vệ tài khoản</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Xác minh email</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Chúng tôi đã gửi liên kết xác minh tới <strong>{{ auth()->user()->email }}</strong>. Vui lòng mở liên kết trong email trước khi truy cập khu vực nghiệp vụ.</p>
        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white transition-colors hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600">Gửi lại email xác minh</button>
        </form>
    </div>
@endsection
