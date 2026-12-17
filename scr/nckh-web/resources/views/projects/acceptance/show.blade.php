@extends('layouts.portal')
@section('title', 'Nghiệm thu đề tài')
@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <header class="space-y-2">
        <a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('progress.show', $project) }}">← Kế hoạch và tiến độ</a>
        <h1 class="text-2xl font-bold">Nghiệm thu đề tài</h1>
        <p class="break-words text-slate-700">{{ $project->title }}</p>
        <p class="font-semibold text-blue-800">{{ match($project->lifecycle_stage) {
            'acceptance' => 'Đang nghiệm thu', 'awaiting_finalization' => 'Chờ hoàn thiện sau nghiệm thu',
            'acceptance_failed' => 'Không đạt · Chờ xử lý có thẩm quyền', 'completed' => 'Đã hoàn thành',
            'closed_unsuccessful' => 'Đã đóng do không đạt', 'project_cancelled' => 'Đã hủy', 'project_stopped' => 'Đã dừng',
            'in_progress' => 'Đang thực hiện', default => 'Chưa sẵn sàng nghiệm thu',
        } }}</p>
        @if ($project->closed_at)<p class="text-sm text-slate-600">Kết thúc {{ $project->closed_at->format('d/m/Y H:i') }}</p>@endif
        @if ($closure?->reason)<p class="whitespace-pre-wrap break-words text-sm">{{ $closure->reason }}</p>@endif
        @if ($closure?->decision_link_id)<a class="text-sm font-semibold text-blue-700" href="{{ route('acceptance.download-authority', [$project, $closure->decision_link_id]) }}">Tải văn bản đóng đề tài</a>@endif
    </header>
    <x-projects.execution-errors />

    @if ($contract && $context !== null)
        <details class="rounded-xl border border-slate-200 bg-white p-4" @if(old('completion_summary')) open @endif>
            <summary class="cursor-pointer font-semibold text-blue-700">{{ $context['previous_acceptance_result_id'] ? 'Nộp hồ sơ nghiệm thu lại' : 'Nộp hồ sơ nghiệm thu' }}</summary>
            <form action="{{ route('acceptance.submit', $project) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-3">
                @csrf
                <input type="hidden" name="previous_request_id" value="{{ $latest?->id ?? 0 }}">
                <input type="hidden" name="contract_id" value="{{ $contract->id }}">
                <input type="hidden" name="current_due_on" value="{{ $project->current_due_on->toDateString() }}">
                <p class="break-words text-sm">Hợp đồng {{ $contract->contract_number }} · Hạn hiện hành {{ $project->current_due_on->format('d/m/Y') }}</p>
                <p class="break-words text-sm">Thuyết minh đã duyệt v{{ $approvedDocument->version_number }} · {{ $approvedDocument->original_name }}</p>
                @if ($approvedDocument->content?->expected_products)
                    <p class="whitespace-pre-wrap break-words text-sm">Sản phẩm theo thuyết minh · {{ $approvedDocument->content->expected_products }}</p>
                @endif
                <x-projects.extension-note name="completion_summary" label="Tóm tắt kết quả thực hiện" required />
                <x-projects.extension-note name="products_summary" label="Sản phẩm và sự phù hợp với thuyết minh đã duyệt" required />
                @include('projects.acceptance.files')
                <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Gửi hồ sơ nghiệm thu</button>
            </form>
        </details>
    @endif

    @foreach ($applications as $application)
        @if ($participant || $application->results->isNotEmpty())
            <details class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 sm:p-5" @if($loop->first) open @endif>
                <summary class="cursor-pointer font-semibold">Lượt hồ sơ {{ $application->attempt_number }}{{ $application->previous_acceptance_result_id ? ' · Nghiệm thu lại' : '' }}</summary>
                @if ($participant)
                    @include('projects.acceptance.application')
                @endif
                @foreach ($application->results as $result)
                    @include('projects.acceptance.result')
                @endforeach
            </details>
        @endif
    @endforeach
    @if ($applications->isEmpty() || (! $participant && $applications->every(fn ($item) => $item->results->isEmpty())))
        <p class="text-sm text-slate-600">{{ $participant ? 'Chưa có hồ sơ nghiệm thu.' : 'Chưa có kết quả được công bố.' }}</p>
    @endif

    @if ($participant && ($submissionHistory->isNotEmpty() || $finalOpen))
        @include('projects.acceptance.finalization')
    @endif
    @if ($staff && ! $project->closed_at && $project->execution_started_on)
        @include('projects.acceptance.closure')
    @endif
</div>
@endsection
