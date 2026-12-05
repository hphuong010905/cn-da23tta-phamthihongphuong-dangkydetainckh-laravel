@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài NCKH')

@section('content')
    <div class="mx-auto max-w-6xl">
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Khu vực cán bộ NCKH</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">Hồ sơ đề tài NCKH</h1>
        <p class="mt-2 text-sm text-slate-600">Tra cứu hồ sơ đã gửi để tiếp nhận hoặc yêu cầu bổ sung.</p>
        @if ($inspectionFilterAvailable)
            <p class="mt-3 text-sm">
                <a class="font-semibold text-blue-700 hover:underline" href="{{ route('school-staff.projects.index', $awaitingInspection ? [] : ['awaiting_inspection' => 1]) }}">{{ $awaitingInspection ? 'Xem tất cả hồ sơ' : 'Xem hồ sơ hoàn thiện đang chờ kiểm tra' }}</a>
            </p>
        @endif

        <form method="GET" action="{{ route('school-staff.projects.index') }}" class="mt-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[minmax(0,1fr)_minmax(0,12rem)_auto] sm:items-end sm:p-5">
            @if ($awaitingInspection)<input type="hidden" name="awaiting_inspection" value="1">@endif
            <div class="min-w-0">
                <label for="q" class="block text-sm font-medium text-slate-700">Tên đề tài hoặc sinh viên chủ nhiệm</label>
                <input id="q" name="q" type="search" value="{{ $search }}" maxlength="255" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600" placeholder="Nhập từ khóa">
                @error('q') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="min-w-0">
                <label for="status" class="block text-sm font-medium text-slate-700">Trạng thái</label>
                <select id="status" name="status" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    <option value="">Tất cả</option>
                    @foreach (\App\Enums\ProjectStatus::cases() as $choice)
                        <option value="{{ $choice->value }}" @selected($status === $choice->value)>{{ $choice->label() }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Tìm kiếm</button>
        </form>

        <div class="mt-5 space-y-3">
            @forelse ($projects as $project)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hồ sơ #{{ $project->id }}</p>
                            <h2 class="mt-2 break-words text-lg font-semibold text-slate-900">{{ $project->title }}</h2>
                            <p class="mt-2 break-words text-sm text-slate-600">Chủ nhiệm: {{ $project->principalStudent->name }} · {{ $project->principalStudent->email }}</p>
                            <p class="mt-1 break-words text-sm text-slate-600">Giảng viên hướng dẫn: {{ $project->supervisorLecturer->name }}</p>
                            <p class="mt-1 text-xs text-slate-500">Gửi lần đầu: {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-site.project-status :status="$project->status" />
                            <a href="{{ route('school-staff.projects.show', $awaitingInspection ? ['project' => $project, 'tab' => 'review'] : $project) }}" class="text-sm font-semibold text-blue-700 hover:underline">Xem chi tiết</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                    <p class="font-semibold text-slate-900">Không tìm thấy hồ sơ đề tài phù hợp.</p>
                </div>
            @endforelse
        </div>
        <div class="mt-6">{{ $projects->links() }}</div>
    </div>
@endsection
