        <section class="rounded-2xl border border-blue-100 bg-blue-50 p-4 sm:p-5" aria-label="Tình trạng xử lý hiện tại">
            <h2 class="font-semibold text-blue-900">Tình trạng xử lý hiện tại</h2>
            @if ($project->status === \App\Enums\ProjectStatus::Submitted)
                <p class="mt-1 text-sm text-slate-700">Hồ sơ đã gửi. Cán bộ có thể tiếp nhận hoặc yêu cầu bổ sung.</p>
            @elseif ($project->status === \App\Enums\ProjectStatus::SupplementationRequested)
                <p class="mt-1 text-sm text-slate-700">Đang chờ sinh viên bổ sung hồ sơ theo yêu cầu.</p>
            @else
                <p class="mt-1 text-sm text-slate-700">Hồ sơ đã tiếp nhận. Lịch thẩm định và kết quả hội đồng được theo dõi riêng.</p>
                <a href="{{ route('school-staff.projects.show', ['project' => $project, 'tab' => 'review']) }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-blue-700 hover:underline">Đến phần Thẩm định →</a>
            @endif
        </section>

        @if ($project->status === \App\Enums\ProjectStatus::Submitted)
            <section class="grid gap-5 lg:grid-cols-2" aria-label="Xử lý hồ sơ">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-semibold text-slate-900">Tiếp nhận hồ sơ</h2>
                    <p class="mt-2 text-sm text-slate-600">Ghi nhận hồ sơ đã được cán bộ tiếp nhận. Đây không phải kết quả xét duyệt của hội đồng.</p>
                    <form method="POST" action="{{ route('school-staff.projects.receive', $project) }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="ui_form" value="receive">
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Tiếp nhận hồ sơ</button>
                    </form>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-lg font-semibold text-slate-900">Yêu cầu bổ sung</h2>
                    <details id="supplementation-form" class="mt-4 rounded-xl border border-slate-200 p-3" @if ($openForm === 'supplementation') open @endif>
                        <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">Nhập yêu cầu bổ sung</summary>
                    <form method="POST" action="{{ route('school-staff.projects.supplementation-requests.store', $project) }}" class="mt-3 space-y-3 border-t border-slate-200 pt-3">
                        @csrf
                        <input type="hidden" name="ui_form" value="supplementation">
                        <div>
                            <label for="note" class="block text-sm font-medium text-slate-700">Nội dung yêu cầu bổ sung</label>
                            <textarea id="note" name="note" rows="4" maxlength="5000" required class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">{{ old('note') }}</textarea>
                            @error('note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="min-h-11 w-full rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition-colors hover:bg-blue-50 sm:w-auto">Gửi yêu cầu bổ sung</button>
                    </form>
                    </details>
                </div>
            </section>
        @elseif ($project->status === \App\Enums\ProjectStatus::SupplementationRequested && $project->openRevisionRequest)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
                <h2 class="font-semibold text-amber-900">Đang chờ sinh viên bổ sung</h2>
                <p class="mt-2 whitespace-pre-wrap break-words text-sm text-amber-900">{{ $project->openRevisionRequest->note }}</p>
                <p class="mt-2 text-xs text-amber-800">Yêu cầu lúc {{ $project->openRevisionRequest->requested_at->format('d/m/Y H:i') }}</p>
            </section>
        @endif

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
