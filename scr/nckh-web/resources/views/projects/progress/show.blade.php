@extends('layouts.portal')
@section('title', 'Kế hoạch và tiến độ')
@section('content')
    <header class="mb-6 space-y-2">
        <h1 class="text-2xl font-bold">Kế hoạch và tiến độ</h1>
        <p class="break-words text-slate-700">{{ $project->title }}</p>
        @if ($project->execution_started_on)
            <a href="{{ route('acceptance.show', $project) }}" class="inline-block text-sm font-semibold text-blue-700 hover:underline">Nghiệm thu đề tài</a>
        @endif
        @if ($execution)
            <p class="text-sm text-slate-600">Thời gian thực hiện {{ $project->execution_started_on->format('d/m/Y') }} – {{ $project->current_due_on->format('d/m/Y') }}</p>
        @else
            <p class="text-sm text-slate-600">Đề tài chưa được phép thao tác trong giai đoạn thực hiện.</p>
        @endif
    </header>
    <x-projects.execution-errors />

    <div class="grid gap-5 xl:grid-cols-2 xl:items-start">
        <section class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-lg font-semibold">Kế hoạch và mốc công việc</h2>
            @if ($principal && $execution && ($plans->isEmpty() || $plans->first()->planReview))
                @include('projects.progress.plan-form')
            @endif
            @forelse ($plans as $plan)
                <details class="rounded-xl border border-slate-200 p-3" @if($plan->id === $active?->id || $loop->first) open @endif>
                    <summary class="cursor-pointer break-words font-semibold">Đợt {{ $plan->sequence_number }} ·
                        {{ $plan->id === $active?->id ? 'Đang hiệu lực' : match($plan->planReview?->event_type) {
                            \App\Models\ProjectLifecycleEvent::PLAN_CONFIRMED => 'Đã xác nhận · Lịch sử',
                            \App\Models\ProjectLifecycleEvent::PLAN_RETURNED => 'Đã trả lại',
                            default => 'Chờ GVHD xem xét',
                        } }}
                    </summary>
                    @if ($plan->planReview?->reason)
                        <p class="mt-2 whitespace-pre-wrap break-words text-sm">{{ $plan->planReview->reason }}</p>
                    @endif
                    @if ($execution && $supervisor && ! $plan->planReview)
                        <x-projects.progress-review :action="route('progress.plans.review', [$project, $plan])" />
                    @endif
                    @foreach ($plan->milestones as $milestone)
                        @include('projects.progress.milestone')
                    @endforeach
                </details>
            @empty
                <p class="text-sm text-slate-600">Chưa có kế hoạch {{ $member ? 'đang hiệu lực' : 'được nộp' }}.</p>
            @endforelse
        </section>

        <section class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="text-lg font-semibold">Kỳ báo cáo tiến độ</h2>
            @if ($staff)
                <p class="text-sm text-slate-700">{{ $periods->whereNull('cancelled_at')->filter(fn ($period) => $period->reports->isNotEmpty() && $states[$period->reports->first()->id] === 'received')->count() }} kỳ đã tiếp nhận báo cáo.</p>
            @endif
            @if ($suggestions)
                <details class="rounded-xl bg-slate-50 p-3">
                    <summary class="cursor-pointer font-semibold">Tạo kỳ theo tháng</summary>
                    <form method="POST" action="{{ route('progress.periods.store', $project) }}" class="mt-3 space-y-3">
                        @csrf
                        <label class="block text-sm font-semibold">Kỳ đề xuất
                            <select name="month" class="mt-1 w-full rounded-lg border border-slate-300 px-2 py-2" required>
                                @foreach ($suggestions as $key => $month)
                                    <option value="{{ $key }}" @selected(old('month') === $key)>{{ $month['period_name'] }} · {{ $month['period_start_on'] }} – {{ $month['period_end_on'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <x-projects.execution-input type="datetime-local" name="due_at" label="Hạn nộp" required />
                        <x-projects.execution-input name="instructions" label="Hướng dẫn nếu có" maxlength="5000" />
                        <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Lưu kỳ báo cáo</button>
                    </form>
                </details>
            @endif
            @forelse ($periods as $period)
                @include('projects.progress.period')
            @empty
                <p class="text-sm text-slate-600">Chưa có kỳ báo cáo {{ $staff ? 'được tạo' : 'đã công bố' }}.</p>
            @endforelse
        </section>
    </div>
@endsection
