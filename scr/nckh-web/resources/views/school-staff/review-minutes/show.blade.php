@extends('layouts.portal')

@section('title', 'Biên bản xét duyệt #' . $minute->id)

@section('content')
    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('school-staff.review-minutes.create') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Lưu biên bản khác</a>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h1 class="text-2xl font-bold text-slate-900">Biên bản xét duyệt #{{ $minute->id }}</h1>
            <p class="mt-2 break-words text-sm text-slate-700">{{ $minute->reference_code ?: 'Chưa có số/ký hiệu' }} · {{ $minute->original_name }}</p>
            @if ($minute->meeting_on)<p class="mt-2 text-sm text-slate-700">Ngày họp: {{ $minute->meeting_on->format('d/m/Y') }}</p>@endif
            @if ($minute->meeting_location)<p class="mt-2 break-words text-sm text-slate-700">Địa điểm: {{ $minute->meeting_location }}</p>@endif
            @if ($minute->source_reference)<p class="mt-2 break-words text-sm text-slate-700">Nguồn: {{ $minute->source_reference }}</p>@endif
            <p class="mt-3 text-xs text-slate-600">{{ $minute->recordedBy->name }} ghi nhận lúc {{ $minute->recorded_at->format('d/m/Y H:i') }}.</p>
            <a href="{{ route('school-staff.review-minutes.download', $minute) }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Tải tệp biên bản</a>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900">Kết quả được liên kết</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($minute->resultLinks as $link)
                    <li class="rounded-xl bg-slate-50 p-3">
                        <a href="{{ route('school-staff.projects.show', ['project' => $link->result->project_id, 'tab' => 'review']) }}" class="break-words font-semibold text-blue-700 hover:underline">Hồ sơ #{{ $link->result->project_id }} · {{ $link->result->project->title }}</a>
                        <span class="text-slate-600"> · kết quả phiên bản {{ $link->result->version_number }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
