@extends('layouts.portal')

@section('title', 'Giảng viên chờ xác nhận')

@section('content')
    <h1 class="font-bold text-site-footer">Giảng viên chờ xác nhận</h1>
    <p class="mt-2 text-slate-700">Các tài khoản trong danh sách đã xác minh email.</p>

    <ul class="mt-5 space-y-3">
        @forelse ($lecturers as $lecturer)
            <li class="portal-panel grid gap-3 md:grid-cols-[minmax(0,1fr)_minmax(11rem,auto)_auto] md:items-center">
                <div class="min-w-0">
                    <h2 class="portal-card-title">{{ $lecturer->name }}</h2>
                    <p class="mt-1 text-slate-700">{{ $lecturer->email }}</p>
                </div>
                <dl>
                    <dt class="portal-meta">Xác minh email</dt>
                    <dd><time datetime="{{ $lecturer->email_verified_at->toIso8601String() }}">{{ $lecturer->email_verified_at->format('d/m/Y H:i') }}</time></dd>
                </dl>
                <form method="POST" action="{{ route('admin.lecturers.approve', $lecturer) }}">
                    @csrf
                    <button type="submit" class="portal-button">Xác nhận</button>
                </form>
            </li>
        @empty
            <li class="portal-empty">Không có tài khoản giảng viên nào đang chờ xác nhận.</li>
        @endforelse
    </ul>
    <div class="mt-5">{{ $lecturers->links() }}</div>
@endsection
