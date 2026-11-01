@extends('layouts.portal')

@section('title', 'Cán bộ NCKH')

@section('content')
    <div class="mx-auto max-w-6xl">
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Quản trị tài khoản</p>
                <h1 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">Cán bộ NCKH</h1>
                <p class="mt-2 text-sm text-slate-600">Tài khoản cán bộ được cấp bởi quản trị viên và cần xác minh email trước khi sử dụng.</p>
            </div>
            <a href="{{ route('admin.staff.create') }}" class="inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Cấp tài khoản cán bộ</a>
        </div>

        <div class="space-y-3">
            @forelse ($staff as $member)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="break-words text-base font-semibold text-slate-900">{{ $member->name }}</h2>
                            <p class="mt-1 break-all text-sm text-slate-600">{{ $member->email }}</p>
                            <p class="mt-2 text-xs text-slate-500">Tạo lúc {{ $member->created_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-green-50 text-green-800' => $member->email_verified_at !== null,
                            'bg-amber-50 text-amber-800' => $member->email_verified_at === null,
                        ])>{{ $member->email_verified_at ? 'Đã xác minh' : 'Chưa xác minh' }}</span>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                    <p class="font-semibold text-slate-900">Chưa có tài khoản cán bộ NCKH.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $staff->links() }}</div>
    </div>
@endsection
