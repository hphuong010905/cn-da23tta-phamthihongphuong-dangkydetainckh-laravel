@extends('layouts.portal')

@section('title', 'Giảng viên chờ xác nhận')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Quản trị tài khoản</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">Giảng viên chờ xác nhận</h1>
            <p class="mt-2 text-sm text-slate-600">Chỉ hiển thị tài khoản giảng viên đã xác minh email.</p>
        </div>
        <a href="{{ route('app.admin') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold transition-colors hover:border-blue-200 hover:bg-blue-50">Quay lại</a>
    </div>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead class="bg-slate-50 text-slate-600"><tr><th scope="col" class="px-5 py-4">Họ tên</th><th scope="col" class="px-5 py-4">Email</th><th scope="col" class="px-5 py-4">Xác minh email</th><th scope="col" class="px-5 py-4">Thao tác</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($lecturers as $lecturer)
                    <tr>
                        <td class="px-5 py-4 font-medium">{{ $lecturer->name }}</td>
                        <td class="px-5 py-4">{{ $lecturer->email }}</td>
                        <td class="px-5 py-4">{{ $lecturer->email_verified_at->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-4">
                            <form method="POST" action="{{ route('admin.lecturers.approve', $lecturer) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 font-semibold text-white transition-colors hover:bg-blue-700">Xác nhận</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Không có tài khoản giảng viên nào đang chờ xác nhận.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $lecturers->links() }}</div>
@endsection
