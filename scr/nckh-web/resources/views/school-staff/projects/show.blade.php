@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài #' . $project->id)

@section('content')
    <div class="mx-auto max-w-6xl space-y-5">
        <a href="{{ route('school-staff.projects.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Danh sách hồ sơ</a>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hồ sơ #{{ $project->id }}</p>
                <h1 class="mt-2 break-words text-2xl font-bold text-slate-900 sm:text-3xl">{{ $project->title }}</h1>
                <p class="mt-2 text-sm text-slate-600">Gửi lần đầu: {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
            </div>
            <x-site.project-status :status="$project->status" />
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-slate-900">Người tham gia</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="font-semibold text-slate-700">Chủ nhiệm</dt><dd class="mt-1 break-words text-slate-600">{{ $project->principalStudent->name }} · {{ $project->principalStudent->email }}</dd></div>
                    <div><dt class="font-semibold text-slate-700">Giảng viên hướng dẫn</dt><dd class="mt-1 break-words text-slate-600">{{ $project->supervisorLecturer->name }} · {{ $project->supervisorLecturer->email }}</dd></div>
                </dl>
                <h3 class="mt-5 text-sm font-semibold text-slate-700">Thành viên bổ sung</h3>
                <ul class="mt-2 space-y-2 text-sm text-slate-600">
                    @forelse ($project->members as $member)
                        <li class="break-words rounded-lg bg-slate-50 px-3 py-2">{{ $member->name }} · {{ $member->email }}@if ($member->student_code) · {{ $member->student_code }} @endif</li>
                    @empty
                        <li>Không có thành viên bổ sung.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-slate-900">Phiên bản thuyết minh</h2>
                <ul class="mt-4 divide-y divide-slate-200">
                    @forelse ($project->documents as $document)
                        <li class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0">
                            <div class="min-w-0">
                                <p class="break-all text-sm font-medium text-slate-800">{{ $document->original_name }}</p>
                                <p class="mt-1 text-xs text-slate-600">Phiên bản {{ $document->version_number }} · {{ $document->created_at->format('d/m/Y H:i') }} · {{ $document->uploadedBy->name }}</p>
                            </div>
                            <a href="{{ route('school-staff.projects.documents.download', [$project, $document]) }}" class="text-sm font-semibold text-blue-700 hover:underline">Tải tệp</a>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-600">Không có tài liệu.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        @if ($project->status === \App\Enums\ProjectStatus::Submitted)
            <section class="grid gap-5 lg:grid-cols-2" aria-label="Xử lý hồ sơ">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-semibold text-slate-900">Tiếp nhận hồ sơ</h2>
                    <p class="mt-2 text-sm text-slate-600">Ghi nhận hồ sơ đã được cán bộ tiếp nhận. Đây không phải kết quả xét duyệt của hội đồng.</p>
                    <form method="POST" action="{{ route('school-staff.projects.receive', $project) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Tiếp nhận hồ sơ</button>
                    </form>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-semibold text-slate-900">Yêu cầu bổ sung</h2>
                    <form method="POST" action="{{ route('school-staff.projects.supplementation-requests.store', $project) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="note" class="block text-sm font-medium text-slate-700">Nội dung yêu cầu bổ sung</label>
                            <textarea id="note" name="note" rows="4" maxlength="5000" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                            @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="w-full rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-50 sm:w-auto">Yêu cầu bổ sung</button>
                    </form>
                </div>
            </section>
        @elseif ($project->status === \App\Enums\ProjectStatus::SupplementationRequested && $project->openRevisionRequest)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
                <h2 class="font-semibold text-amber-900">Đang chờ sinh viên bổ sung</h2>
                <p class="mt-2 whitespace-pre-wrap break-words text-sm text-amber-900">{{ $project->openRevisionRequest->note }}</p>
                <p class="mt-2 text-xs text-amber-800">Yêu cầu lúc {{ $project->openRevisionRequest->requested_at->format('d/m/Y H:i') }}</p>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="review-schedule-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="review-schedule-title" class="text-lg font-semibold text-slate-900">Lịch thẩm định</h2>
                @if ($activeSchedule)
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-800">Đang có lịch</span>
                @elseif ($latestSchedule)
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">Lịch đã hủy</span>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-600">Ngày giờ hiển thị theo giờ Việt Nam.</p>

            @error('review_schedule') <p class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $message }}</p> @enderror

            @if ($activeSchedule)
                <div class="mt-4 rounded-xl bg-blue-50 p-4 text-sm text-slate-800">
                    <p class="font-semibold text-blue-900">{{ $activeSchedule->scheduled_at->format('d/m/Y H:i') }}</p>
                    <p class="mt-1 break-words">Địa điểm: {{ $activeSchedule->location }}</p>
                    <p class="mt-2 text-xs text-slate-600">{{ $activeSchedule->recordedBy->name }} ghi nhận lúc {{ $activeSchedule->created_at->format('d/m/Y H:i') }}</p>
                </div>
                <div class="mt-5 grid gap-5 lg:grid-cols-2">
                    <form method="POST" action="{{ route('school-staff.projects.review-schedule.reschedule', $project) }}" class="space-y-3 rounded-xl border border-slate-200 p-4">
                        @csrf
                        <input type="hidden" name="expected_version" value="{{ $latestSchedule->version_number }}">
                        <h3 class="font-semibold text-slate-900">Đổi lịch</h3>
                        <div>
                            <label for="reschedule-at" class="block text-sm font-medium text-slate-700">Ngày giờ mới</label>
                            <input id="reschedule-at" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                            @error('scheduled_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="reschedule-location" class="block text-sm font-medium text-slate-700">Địa điểm mới</label>
                            <input id="reschedule-location" type="text" name="location" value="{{ old('location', $activeSchedule->location) }}" maxlength="255" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                            @error('location') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="reschedule-note" class="block text-sm font-medium text-slate-700">Lý do đổi lịch</label>
                            <textarea id="reschedule-note" name="note" rows="3" maxlength="5000" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                            @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">Đổi lịch</button>
                    </form>
                    <form method="POST" action="{{ route('school-staff.projects.review-schedule.cancel', $project) }}" class="space-y-3 rounded-xl border border-amber-200 p-4">
                        @csrf
                        <input type="hidden" name="expected_version" value="{{ $latestSchedule->version_number }}">
                        <h3 class="font-semibold text-slate-900">Hủy lịch hiện hành</h3>
                        <div>
                            <label for="cancel-note" class="block text-sm font-medium text-slate-700">Lý do hủy lịch</label>
                            <textarea id="cancel-note" name="note" rows="3" maxlength="5000" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                            @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="min-h-11 w-full rounded-xl border border-amber-300 bg-white px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-50 sm:w-auto">Hủy lịch</button>
                    </form>
                </div>
            @elseif ($project->status === \App\Enums\ProjectStatus::Received)
                @if ($latestSchedule)
                    <div class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">
                        <p class="font-semibold">Lịch đã hủy lúc {{ $latestSchedule->created_at->format('d/m/Y H:i') }}</p>
                        <p class="mt-1 whitespace-pre-wrap break-words">Lý do: {{ $latestSchedule->note }}</p>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-600">Chưa có lịch thẩm định.</p>
                @endif
                <form method="POST" action="{{ route('school-staff.projects.review-schedule.store', $project) }}" class="mt-5 grid gap-3 sm:max-w-xl">
                    @csrf
                    <input type="hidden" name="expected_version" value="{{ $latestSchedule?->version_number ?? 0 }}">
                    <div>
                        <label for="schedule-at" class="block text-sm font-medium text-slate-700">Ngày giờ thẩm định</label>
                        <input id="schedule-at" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                        @error('scheduled_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="schedule-location" class="block text-sm font-medium text-slate-700">Địa điểm</label>
                        <input id="schedule-location" type="text" name="location" value="{{ old('location') }}" maxlength="255" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                        @error('location') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="schedule-note" class="block text-sm font-medium text-slate-700">Ghi chú (tùy chọn)</label>
                        <textarea id="schedule-note" name="note" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                        @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">Lập lịch thẩm định</button>
                </form>
            @else
                <p class="mt-3 text-sm text-slate-600">Cần tiếp nhận hồ sơ trước khi lập lịch thẩm định.</p>
            @endif

            @if ($project->reviewScheduleEvents->isNotEmpty())
                <h3 class="mt-6 border-t border-slate-200 pt-5 text-sm font-semibold text-slate-800">Lịch sử lập, đổi và hủy lịch</h3>
                <ol class="mt-3 space-y-3 text-sm">
                    @foreach ($project->reviewScheduleEvents as $event)
                        @php
                            $isScheduled = $event->event_type === \App\Enums\ReviewScheduleEventType::Scheduled;
                            $isRescheduled = $event->event_type === \App\Enums\ReviewScheduleEventType::Rescheduled;
                        @endphp
                        <li @class([
                            'min-w-0 rounded-r-xl border-l-4 p-3 sm:p-4',
                            'border-blue-600 bg-blue-50' => $isScheduled,
                            'border-amber-600 bg-amber-50' => $isRescheduled,
                            'border-red-600 bg-red-50' => ! $isScheduled && ! $isRescheduled,
                        ])>
                            <p @class([
                                'font-semibold',
                                'text-blue-900' => $isScheduled,
                                'text-amber-900' => $isRescheduled,
                                'text-red-900' => ! $isScheduled && ! $isRescheduled,
                            ])>{{ $isScheduled ? 'Lập lịch thẩm định' : ($isRescheduled ? 'Thay đổi lịch thẩm định' : 'Hủy lịch thẩm định') }}</p>
                            @if ($event->scheduled_at)
                                <p class="mt-1 break-words text-slate-800">{{ $isRescheduled ? 'Ngày giờ mới' : 'Ngày giờ' }}: {{ $event->scheduled_at->format('d/m/Y H:i') }}</p>
                                <p class="mt-1 break-words text-slate-800">{{ $isRescheduled ? 'Địa điểm mới' : 'Địa điểm' }}: {{ $event->location }}</p>
                            @endif
                            @if ($event->note)
                                <p class="mt-1 whitespace-pre-wrap break-words text-slate-800">{{ $isScheduled ? 'Ghi chú' : ($isRescheduled ? 'Lý do đổi lịch' : 'Lý do hủy lịch') }}: {{ $event->note }}</p>
                            @endif
                            <p class="mt-2 break-words text-xs text-slate-700">Cán bộ ghi nhận: {{ $event->recordedBy->name }} · {{ $event->created_at->format('d/m/Y H:i') }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-slate-900">Lịch sử trạng thái</h2>
                <p class="mt-1 text-xs text-slate-500">Lịch sử được ghi nhận từ khi chức năng theo dõi trạng thái được đưa vào sử dụng.</p>
                <ol class="mt-4 space-y-3 text-sm">
                    @forelse ($project->statusHistories as $history)
                        <li class="border-l-2 border-blue-200 pl-3">
                            <p class="font-medium text-slate-800">{{ \App\Enums\ProjectStatus::tryFrom($history->from_status ?? '')?->label() ?? 'Bắt đầu' }} → {{ \App\Enums\ProjectStatus::tryFrom($history->to_status)?->label() ?? $history->to_status }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ $history->created_at->format('d/m/Y H:i') }} · {{ $history->changedBy->name }}</p>
                            @if ($history->note) <p class="mt-1 whitespace-pre-wrap break-words text-slate-600">{{ $history->note }}</p> @endif
                        </li>
                    @empty
                        <li class="text-slate-600">Chưa có lịch sử trạng thái từ khi tính năng được đưa vào sử dụng.</li>
                    @endforelse
                </ol>
            </section>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-slate-900">Các lần yêu cầu bổ sung</h2>
                <ol class="mt-4 space-y-3 text-sm">
                    @forelse ($project->revisionRequests as $revision)
                        <li class="rounded-xl bg-slate-50 p-3">
                            <p class="whitespace-pre-wrap break-words text-slate-800">{{ $revision->note }}</p>
                            <p class="mt-2 text-xs text-slate-600">{{ $revision->requested_at->format('d/m/Y H:i') }} · {{ $revision->requestedBy->name }}</p>
                            <p class="mt-1 text-xs text-slate-600">{{ $revision->resolved_at ? 'Đã bổ sung lúc '.$revision->resolved_at->format('d/m/Y H:i') : 'Chưa bổ sung' }}</p>
                        </li>
                    @empty
                        <li class="text-slate-600">Chưa có yêu cầu bổ sung.</li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
@endsection
