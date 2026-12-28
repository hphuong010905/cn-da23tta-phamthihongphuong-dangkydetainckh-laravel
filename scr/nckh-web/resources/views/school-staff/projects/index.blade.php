@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài NCKH')

@section('content')
    <div>
        <h1 class="font-bold text-site-footer">Hồ sơ đề tài NCKH</h1>
        <p class="mt-2 text-slate-700">Tìm hồ sơ theo đề tài, chủ nhiệm hoặc trạng thái xử lý.</p>
        @if ($inspectionFilterAvailable)
            <p class="mt-2">
                <a class="portal-action-link" href="{{ route('school-staff.projects.index', $awaitingInspection ? [] : ['awaiting_inspection' => 1]) }}">{{ $awaitingInspection ? 'Xem tất cả hồ sơ' : 'Xem hồ sơ hoàn thiện đang chờ kiểm tra' }}</a>
            </p>
        @endif

        <form method="GET" action="{{ route('school-staff.projects.index') }}" class="portal-panel mt-4 grid gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(9rem,12rem)_minmax(10rem,14rem)_auto] md:items-end">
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
            <x-site.product-filter :selected="$product" />
            @error('product') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            <div class="grid grid-cols-[1fr_auto] gap-2 md:flex">
                <button type="submit" class="portal-button">Tìm kiếm</button>
                @if ($search !== '' || $status !== null)
                    <a href="{{ route('school-staff.projects.index', $awaitingInspection ? ['awaiting_inspection' => 1] : []) }}" class="portal-button-secondary">Đặt lại</a>
                @endif
            </div>
        </form>

        <div class="mt-5 space-y-3">
            @forelse ($projects as $project)
                <article class="portal-panel">
                    <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_auto] md:items-start">
                        <div class="min-w-0">
                            <p class="portal-meta font-medium">Hồ sơ #{{ $project->id }}</p>
                            <h2 class="portal-card-title mt-1">{{ $project->title }}</h2>
                            <p class="mt-2 break-words text-sm text-slate-600">Chủ nhiệm: {{ $project->principalStudent->name }} · {{ $project->principalStudent->email }}</p>
                            <p class="mt-1 break-words text-sm text-slate-600">Giảng viên hướng dẫn: {{ $project->supervisorLecturer->name }}</p>
                            <x-site.project-products :products="\App\Services\Projects\ProposalClassifications::labels($products[$project->id] ?? [])" class="mt-2" />
                            <p class="mt-1 text-xs text-slate-500">Gửi lần đầu: {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <x-site.project-status :status="$project->status" />
                            <x-site.project-stage :stage="$project->lifecycle_stage" />
                            <a href="{{ route('school-staff.projects.show', $awaitingInspection ? ['project' => $project, 'tab' => 'review'] : $project) }}" class="portal-action-link">Xem chi tiết</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="portal-empty">
                    <p class="font-semibold text-slate-900">Không tìm thấy hồ sơ đề tài phù hợp.</p>
                </div>
            @endforelse
        </div>
        <div class="mt-6">{{ $projects->links() }}</div>
    </div>
@endsection
