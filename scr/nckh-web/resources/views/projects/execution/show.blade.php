@extends('layouts.portal')

@section('title', 'Văn bản và thực hiện đề tài')

@section('content')
    <div class="mb-6 space-y-2">
        <a href="{{ $back }}" class="text-sm font-semibold text-blue-700 hover:underline">← Quay lại</a>
        <h1 class="text-2xl font-bold">Văn bản và thực hiện đề tài</h1>
        <p class="break-words text-sm text-slate-600">{{ $project->title }}</p>
        @if ($project->execution_started_on)
            <a href="{{ route('progress.show', $project) }}" class="inline-block text-sm font-semibold text-blue-700 hover:underline">Kế hoạch và tiến độ</a>
            <a href="{{ route('extensions.show', $project) }}" class="ml-3 inline-block text-sm font-semibold text-blue-700 hover:underline">Gia hạn đề tài</a>
            <a href="{{ route('acceptance.show', $project) }}" class="ml-3 inline-block text-sm font-semibold text-blue-700 hover:underline">Nghiệm thu đề tài</a>
        @endif
    </div>

    <x-projects.execution-errors />

    @if ($project->execution_started_on)
        <section class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900">
            <h2 class="font-semibold">Đã xác nhận cho phép thực hiện</h2>
            <p class="mt-1">Bắt đầu {{ $project->execution_started_on->format('d/m/Y') }} · Hạn {{ $project->current_due_on?->format('d/m/Y') ?? 'Chưa ghi nhận' }}</p>
            @if ($execution)
                <p class="mt-1 break-words">Cán bộ {{ $execution->changedBy->name }} xác nhận lúc {{ $execution->occurred_at->format('d/m/Y H:i') }}.</p>
                <p class="mt-1 break-words">Căn cứ quyết định {{ $execution->assignment?->decision->decision_number }} · Hợp đồng {{ $execution->contract?->contract_number }} · Kết quả xét duyệt #{{ $execution->review_result_id }}
                    @if ($execution->inspection_id) · Kiểm tra hoàn thiện #{{ $execution->inspection_id }} @endif
                </p>
                @if ($execution->reason)
                    <p class="mt-1 whitespace-pre-wrap break-words">{{ $execution->reason }}</p>
                @endif
            @endif
        </section>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-2">
        <section class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="font-semibold">Quyết định giao nhiệm vụ</h2>
            @if ($staff && $links->isEmpty())
                <a href="{{ route('execution.decisions.create', ['project' => $project->id]) }}" class="inline-block rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Ghi nhận quyết định</a>
            @endif
            @forelse ($links as $link)
                <article class="space-y-1 rounded-xl border border-slate-200 p-3 text-sm">
                    <h3 class="break-words font-semibold">{{ $link->decision->decision_number }} · {{ $link->decision->subject }}</h3>
                    <p class="break-words text-slate-600">{{ $link->decision->issuing_authority }} · Ban hành {{ $link->decision->issued_on->format('d/m/Y') }} · Hiệu lực từ {{ ($link->decision->effective_on ?? $link->decision->issued_on)->format('d/m/Y') }}</p>
                    <p class="text-slate-600">Từ {{ $link->assigned_start_on?->format('d/m/Y') ?? '—' }} đến {{ $link->assigned_due_on?->format('d/m/Y') ?? '—' }} · Thuyết minh v{{ $link->approvedDocument?->version_number ?? '—' }}</p>
                    <p>{{ $link->published_at ? 'Đã công bố '.$link->published_at->format('d/m/Y H:i') : 'Nội bộ' }}
                        @if ($staff)
                            · {{ $assignment?->id === $link->id ? 'Đang hiệu lực' : (($link->decision->effective_on ?? $link->decision->issued_on)->isFuture() && ! ($link->decision->effective_on ?? $link->decision->issued_on)->isToday() ? 'Chưa đến ngày hiệu lực' : 'Lịch sử') }}
                        @endif
                    </p>
                    <a href="{{ route('execution.decisions.download', [$project, $link]) }}" class="block break-words font-medium text-blue-700 hover:underline">Tải quyết định · {{ $link->decision->original_name }}</a>
                    @if ($link->published_at || $lockedDecisions->contains($link->id))
                        <p class="text-slate-600">Quyết định đã khóa và không thể chỉnh sửa.</p>
                    @elseif ($staff)
                        <a href="{{ route('execution.decisions.edit', [$project, $link]) }}" class="inline-block font-semibold text-blue-700 hover:underline">Chỉnh sửa quyết định nội bộ</a>
                    @endif
                    @if ($staff && $validAssignment && $assignment->id === $link->id && ! $link->published_at)
                        <x-projects.release-document :action="route('execution.decisions.publish', [$project, $link])" message="Sau khi công bố cho đề tài này, quyết định sẽ bị khóa cho tất cả đề tài đã liên kết." />
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-600">Chưa có quyết định {{ $staff ? 'được ghi nhận' : 'được công bố' }}.</p>
            @endforelse
        </section>

        <section class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="font-semibold">Hợp đồng đã ký</h2>
            @if ($staff && $validAssignment && ! $hasContract)
                @include('projects.execution.contract-form', ['draft' => null])
            @endif
            @forelse ($contracts as $contract)
                <article class="space-y-1 rounded-xl border border-slate-200 p-3 text-sm">
                    <h3 class="break-words font-semibold">{{ $contract->contract_number }} · {{ $contract->contract_title }}</h3>
                    <p class="text-slate-600">Ký ngày {{ $contract->signed_on->format('d/m/Y') }} · Từ {{ $contract->research_start_on?->format('d/m/Y') ?? '—' }} đến {{ $contract->research_due_on?->format('d/m/Y') ?? '—' }}</p>
                    <p>{{ $contract->published_at ? 'Đã công bố '.$contract->published_at->format('d/m/Y H:i') : 'Nội bộ' }}
                        @if ($staff)
                            · {{ $currentContract?->id === $contract->id ? 'Đang hiệu lực' : 'Lịch sử' }}
                        @endif
                    </p>
                    <a href="{{ route('execution.contracts.download', [$project, $contract]) }}" class="block break-words font-medium text-blue-700 hover:underline">Tải hợp đồng · {{ $contract->original_name }}</a>
                    @if ($contract->published_at)
                        <p class="text-slate-600">Hợp đồng đã khóa và không thể chỉnh sửa.</p>
                    @elseif ($staff && $currentContract?->id === $contract->id)
                        @if ($canEditContract)
                            @include('projects.execution.contract-form', ['draft' => $contract])
                        @else
                            <p class="text-slate-600">Hợp đồng đã dùng làm căn cứ và không thể chỉnh sửa.</p>
                        @endif
                    @endif
                    @if ($staff && $validAssignment && $currentContract?->id === $contract->id && ! $contract->published_at)
                        <x-projects.release-document :action="route('execution.contracts.publish', [$project, $contract])" message="Sau khi công bố, hợp đồng sẽ bị khóa và không thể chỉnh sửa." />
                    @endif
                </article>
            @empty
                <p class="text-sm text-slate-600">Chưa có hợp đồng {{ $staff ? 'được ghi nhận' : 'được công bố' }}.</p>
            @endforelse
        </section>
    </div>

    @if ($staff && ! $project->execution_started_on)
        <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <h2 class="font-semibold">Xác nhận cho phép thực hiện</h2>
            @if ($canStart)
                @include('projects.execution.start')
            @else
                <p class="mt-2 text-sm text-slate-600">Cần kết quả Đạt đã công bố, căn cứ hoàn thiện hợp lệ, quyết định liên kết đúng bản thuyết minh và hợp đồng đã ký tương ứng đang hiệu lực.</p>
            @endif
        </section>
    @endif
@endsection
