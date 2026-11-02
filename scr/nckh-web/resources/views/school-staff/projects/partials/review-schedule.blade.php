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
            @if (in_array($openForm, ['schedule-create', 'schedule-reschedule', 'schedule-cancel'], true))
                @error('expected_version') <p class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $message }}</p> @enderror
            @endif

            @if ($activeSchedule)
                <div class="mt-4 rounded-xl bg-blue-50 p-4 text-sm text-slate-800">
                    <p class="font-semibold text-blue-900">{{ $activeSchedule->scheduled_at->format('d/m/Y H:i') }}</p>
                    <p class="mt-1 break-words">Địa điểm: {{ $activeSchedule->location }}</p>
                    <p class="mt-2 text-xs text-slate-600">{{ $activeSchedule->recordedBy->name }} ghi nhận lúc {{ $activeSchedule->created_at->format('d/m/Y H:i') }}</p>
                </div>
                <div class="mt-5 grid gap-3 lg:grid-cols-2">
                    <details id="schedule-reschedule-form" class="min-w-0 rounded-xl border border-slate-200 p-3" @if ($openForm === 'schedule-reschedule') open @endif>
                        <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">Đổi lịch thẩm định</summary>
                    <form method="POST" action="{{ route('school-staff.projects.review-schedule.reschedule', $project) }}" class="mt-3 space-y-3 border-t border-slate-200 pt-3">
                        @csrf
                        <input type="hidden" name="ui_form" value="schedule-reschedule">
                        <input type="hidden" name="expected_version" value="{{ $openForm === 'schedule-reschedule' ? old('expected_version', $latestSchedule->version_number) : $latestSchedule->version_number }}">
                        <div>
                            <label for="reschedule-at" class="block text-sm font-medium text-slate-700">Ngày giờ mới</label>
                            <input id="reschedule-at" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                            @if ($openForm === 'schedule-reschedule') @error('scheduled_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                        </div>
                        <div>
                            <label for="reschedule-location" class="block text-sm font-medium text-slate-700">Địa điểm mới</label>
                            <input id="reschedule-location" type="text" name="location" value="{{ old('location', $activeSchedule->location) }}" maxlength="255" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                            @if ($openForm === 'schedule-reschedule') @error('location') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                        </div>
                        <div>
                            <label for="reschedule-note" class="block text-sm font-medium text-slate-700">Lý do đổi lịch</label>
                            <textarea id="reschedule-note" name="note" rows="3" maxlength="5000" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                            @if ($openForm === 'schedule-reschedule') @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                        </div>
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">Đổi lịch</button>
                    </form>
                    </details>
                    <details id="schedule-cancel-form" class="min-w-0 rounded-xl border border-amber-200 p-3" @if ($openForm === 'schedule-cancel') open @endif>
                        <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-50">Hủy lịch hiện hành</summary>
                    <form method="POST" action="{{ route('school-staff.projects.review-schedule.cancel', $project) }}" class="mt-3 space-y-3 border-t border-amber-200 pt-3">
                        @csrf
                        <input type="hidden" name="ui_form" value="schedule-cancel">
                        <input type="hidden" name="expected_version" value="{{ $openForm === 'schedule-cancel' ? old('expected_version', $latestSchedule->version_number) : $latestSchedule->version_number }}">
                        <div>
                            <label for="cancel-note" class="block text-sm font-medium text-slate-700">Lý do hủy lịch</label>
                            <textarea id="cancel-note" name="note" rows="3" maxlength="5000" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                            @if ($openForm === 'schedule-cancel') @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                        </div>
                        <button type="submit" class="min-h-11 w-full rounded-xl border border-amber-300 bg-white px-4 py-2.5 text-sm font-semibold text-amber-900 hover:bg-amber-50 sm:w-auto">Hủy lịch</button>
                    </form>
                    </details>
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
                <details id="schedule-create-form" class="mt-5 rounded-xl border border-slate-200 p-3 sm:max-w-xl" @if ($openForm === 'schedule-create') open @endif>
                    <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">{{ $latestSchedule ? 'Lập lịch mới' : 'Lập lịch thẩm định' }}</summary>
                <form method="POST" action="{{ route('school-staff.projects.review-schedule.store', $project) }}" class="mt-3 grid gap-3 border-t border-slate-200 pt-3">
                    @csrf
                    <input type="hidden" name="ui_form" value="schedule-create">
                    <input type="hidden" name="expected_version" value="{{ $openForm === 'schedule-create' ? old('expected_version', $latestSchedule?->version_number ?? 0) : ($latestSchedule?->version_number ?? 0) }}">
                    <div>
                        <label for="schedule-at" class="block text-sm font-medium text-slate-700">Ngày giờ thẩm định</label>
                        <input id="schedule-at" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                        @if ($openForm === 'schedule-create') @error('scheduled_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label for="schedule-location" class="block text-sm font-medium text-slate-700">Địa điểm</label>
                        <input id="schedule-location" type="text" name="location" value="{{ old('location') }}" maxlength="255" required class="mt-1 w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">
                        @if ($openForm === 'schedule-create') @error('location') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label for="schedule-note" class="block text-sm font-medium text-slate-700">Ghi chú (tùy chọn)</label>
                        <textarea id="schedule-note" name="note" rows="3" maxlength="5000" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                        @if ($openForm === 'schedule-create') @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror @endif
                    </div>
                    <button type="submit" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 sm:w-auto">Lập lịch thẩm định</button>
                </form>
                </details>
            @else
                <p class="mt-3 text-sm text-slate-600">Cần tiếp nhận hồ sơ trước khi lập lịch thẩm định.</p>
            @endif
        </section>
