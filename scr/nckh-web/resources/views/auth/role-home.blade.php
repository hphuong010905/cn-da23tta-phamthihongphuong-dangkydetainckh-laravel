@extends('layouts.portal')

@section('title', 'Khu vực ' . $role->label())

@section('content')
    <div class="portal-panel">
        <h1 class="font-bold text-site-footer">{{ $role->label() }}</h1>
        <p class="mt-2 text-slate-700">Bạn đã đăng nhập với tài khoản {{ auth()->user()->email }}.</p>
        @if ($role === \App\Enums\UserRole::Lecturer)
            <a href="{{ route('lecturer.statistics.index') }}" class="portal-button-secondary mt-3 w-full sm:w-auto">Thống kê đề tài hướng dẫn</a>
            <a href="{{ route('execution.supervised') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">Văn bản đề tài hướng dẫn</a>
        @endif
        @if ($role === \App\Enums\UserRole::Student)
            <a href="{{ route('student.projects.index') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Hồ sơ đề tài của tôi</a>
        @endif
        @if ($role === \App\Enums\UserRole::SchoolStaff)
            <a href="{{ route('school-staff.projects.index') }}" class="mt-6 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Hồ sơ đề tài NCKH</a>
            <a href="{{ route('staff.statistics.index') }}" class="portal-button-secondary mt-3 w-full sm:ml-2 sm:w-auto">Thống kê</a>
            <a href="{{ route('progress.index') }}" class="portal-button-secondary mt-3 w-full sm:ml-2 sm:w-auto">Theo dõi tiến độ</a>
        @endif
        @if ($role === \App\Enums\UserRole::Admin)
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('admin.lecturers.pending') }}" class="inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Xem giảng viên chờ xác nhận</a>
                <a href="{{ route('admin.accounts.index') }}" class="portal-button-secondary">Thống kê tài khoản</a>
                <a href="{{ route('admin.staff.index') }}" class="inline-flex w-full justify-center rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-50 sm:w-auto">Cán bộ NCKH</a>
            </div>
        @endif
    </div>
    @isset($overview)
        <h2 class="mb-3 mt-5 text-lg font-semibold text-site-footer">Tổng quan đề tài của tôi</h2>
        <x-site.metrics :metrics="$overview['metrics']" />
        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <section class="portal-panel min-w-0 break-words">
                <h2 class="font-semibold text-site-footer">Công việc tiếp theo</h2>
                @forelse ($overview['tasks'] as $task)
                    <a class="mt-2 block text-blue-800 underline" href="{{ $task['url'] }}">{{ $task['label'] }} · {{ $task['project'] }}</a>
                @empty
                    <p class="mt-2 text-sm text-slate-600">Chưa có công việc tiếp theo dành cho chủ nhiệm.</p>
                @endforelse
            </section>
            <section class="portal-panel min-w-0 break-words">
                <h2 class="font-semibold text-site-footer">Kỳ báo cáo sắp đến hạn</h2>
                @if ($overview['upcoming'])
                    <a class="mt-2 block text-blue-800 underline" href="{{ $overview['upcoming']['url'] }}">{{ $overview['upcoming']['name'] }} · {{ $overview['upcoming']['project'] }}</a>
                    <p class="text-sm text-slate-600">Hạn nộp {{ $overview['upcoming']['due']->format('d/m/Y H:i') }}</p>
                @else
                    <p class="mt-2 text-sm text-slate-600">Chưa có kỳ báo cáo cần nộp.</p>
                @endif
            </section>
        </div>
    @endisset
@endsection
