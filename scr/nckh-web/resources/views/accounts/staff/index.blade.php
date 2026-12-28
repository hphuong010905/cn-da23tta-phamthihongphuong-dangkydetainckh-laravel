@extends('layouts.portal')

@section('title', 'Cán bộ NCKH')

@section('content')
    <div>
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <h1 class="font-bold text-site-footer">Cán bộ NCKH</h1>
                <p class="mt-2 text-sm text-slate-600">Tài khoản cán bộ được cấp bởi quản trị viên và cần xác minh email trước khi sử dụng.</p>
            </div>
            <a href="{{ route('admin.staff.create') }}" class="portal-button w-full sm:w-auto">Cấp tài khoản cán bộ</a>
        </div>

        <div class="space-y-3">
            @forelse ($staff as $member)
                <article class="portal-panel">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="portal-card-title">{{ $member->name }}</h2>
                            <p class="mt-1 text-slate-700">{{ $member->email }}</p>
                            <p class="mt-2 text-xs text-slate-500">Tạo lúc {{ $member->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <span @class([
                            'portal-pill',
                            'bg-green-50 text-green-800' => $member->email_verified_at !== null,
                            'bg-amber-50 text-amber-800' => $member->email_verified_at === null,
                        ])>{{ $member->email_verified_at ? 'Đã xác minh' : 'Chưa xác minh' }}</span>
                    </div>
                </article>
            @empty
                <div class="portal-empty">
                    <p class="font-semibold text-slate-900">Chưa có tài khoản cán bộ NCKH.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $staff->links() }}</div>
    </div>
@endsection
