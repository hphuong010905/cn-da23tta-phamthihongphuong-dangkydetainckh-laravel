@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài #' . $project->id)

@section('content')
    @php
        $tabs = ['overview', 'review', 'history'];
        $reviewForms = ['schedule-create', 'schedule-reschedule', 'schedule-cancel', 'result-create', 'result-edit', 'result-publish', 'result-attachments', 'post-review'];
        $oldForm = old('ui_form');
        $requestedForm = request()->query('form');
        $openForm = in_array($requestedForm, [...$reviewForms, 'supplementation'], true) ? $requestedForm : null;
        $activeTab = in_array(request()->query('tab'), $tabs, true) ? request()->query('tab') : 'overview';
        if (in_array(session('ui_tab'), $tabs, true)) {
            $activeTab = session('ui_tab');
        }

        if (in_array($oldForm, [...$reviewForms, 'supplementation'], true)) {
            $openForm = $oldForm;
        }
        if (in_array($openForm, $reviewForms, true)) {
            $activeTab = 'review';
        } elseif ($openForm === 'supplementation') {
            $activeTab = 'overview';
        }
    @endphp

    <div class="mx-auto max-w-6xl space-y-5">
        <a href="{{ route('school-staff.projects.index') }}" class="inline-flex text-sm font-semibold text-blue-700 hover:underline">← Danh sách hồ sơ</a>
        <a href="{{ route('execution.show', $project) }}" class="ml-4 inline-block text-sm font-semibold text-blue-700 hover:underline">Văn bản và thực hiện</a>

        <header class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hồ sơ #{{ $project->id }}</p>
                    <h1 class="mt-1 break-words text-xl font-bold text-slate-900 sm:text-2xl">{{ $project->title }}</h1>
                    <p class="mt-2 text-xs text-slate-600">Gửi lần đầu: {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
                </div>
                <x-site.project-status :status="$project->status" />
            </div>
            <dl class="mt-4 grid min-w-0 gap-2 border-t border-slate-200 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500">Chủ nhiệm</dt><dd class="mt-1 break-words font-medium text-slate-800">{{ $project->principalStudent->name }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500">Giảng viên hướng dẫn</dt><dd class="mt-1 break-words font-medium text-slate-800">{{ $project->supervisorLecturer->name }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500">Lịch thẩm định</dt><dd class="mt-1 break-words text-slate-800">{{ $activeSchedule ? 'Đang có lịch · '.$activeSchedule->scheduled_at->format('d/m/Y H:i') : ($latestSchedule ? 'Lịch đã hủy' : 'Chưa có lịch') }}</dd></div>
                <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500">Kết quả hội đồng</dt><dd class="mt-1 break-words text-slate-800">{{ $latestResult ? ($latestResult->publication ? $latestResult->outcome->label().' · đã công bố' : ($latestResult->isEditableDraft() ? 'Chưa công bố' : 'Bản lưu cũ · Chỉ xem')) : 'Chưa ghi nhận' }}</dd></div>
            </dl>
        </header>

        <nav class="flex min-w-0 gap-1 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-1 shadow-sm" aria-label="Nội dung hồ sơ">
            @foreach (['overview' => 'Tổng quan', 'review' => 'Thẩm định', 'history' => 'Lịch sử'] as $tabId => $tabLabel)
                <a href="{{ route('school-staff.projects.show', ['project' => $project, 'tab' => $tabId]) }}"
                    @if ($activeTab === $tabId) aria-current="page" @endif
                    @class([
                        'min-h-11 min-w-24 flex-1 rounded-xl px-3 py-2.5 text-center text-sm font-semibold transition-colors',
                        'bg-blue-600 text-white' => $activeTab === $tabId,
                        'text-slate-700 hover:bg-blue-50 hover:text-blue-800' => $activeTab !== $tabId,
                    ])>{{ $tabLabel }}</a>
            @endforeach
        </nav>

        <section id="tab-overview" aria-label="Tổng quan hồ sơ" @class(['space-y-5', 'hidden' => $activeTab !== 'overview'])>
            @include('school-staff.projects.partials.overview')
        </section>
        <section id="tab-review" aria-label="Thẩm định hồ sơ" @class(['space-y-5', 'hidden' => $activeTab !== 'review'])>
            @include('school-staff.projects.partials.review-schedule')
            @include('school-staff.projects.partials.review-results')
            @include('school-staff.projects.partials.post-review')
        </section>
        <section id="tab-history" aria-label="Lịch sử hồ sơ" @class(['space-y-5', 'hidden' => $activeTab !== 'history'])>
            @include('school-staff.projects.partials.history')
        </section>
    </div>
@endsection
