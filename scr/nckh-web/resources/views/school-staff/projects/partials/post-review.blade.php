<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="post-review-title">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="post-review-title" class="text-lg font-semibold text-slate-900">Biên bản và hoàn thiện thuyết minh sau hội đồng</h2>
        @if ($postReviewReady)
            <a href="{{ route('school-staff.review-minutes.create') }}" class="text-sm font-semibold text-blue-700 hover:underline">Lưu biên bản xét duyệt</a>
        @endif
    </div>
    <p class="mt-2 text-sm text-slate-600">Biên bản được lưu riêng tư. Kết quả Đạt và yêu cầu hoàn thiện không phải quyết định giao nhiệm vụ.</p>

    @unless ($postReviewReady)
        <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Chức năng này chưa sẵn sàng trên cơ sở dữ liệu hiện tại.</p>
    @else
        @php
            $oldText = function (string $field): string {
                $value = old($field);

                return is_string($value) ? $value : '';
            };
            $oldMinuteId = old('project_review_minute_id');
            $oldMinuteId = is_string($oldMinuteId) || is_int($oldMinuteId) ? (string) $oldMinuteId : '';
        @endphp
        @error('post_review_request') <p class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p> @enderror
        <h3 class="mt-5 text-sm font-semibold text-slate-900">Biên bản gắn với kết quả hiện hành</h3>
        <ul class="mt-2 space-y-2 text-sm">
            @forelse ($currentResultMinutes as $minute)
                <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                    <span class="min-w-0 break-words">{{ $minute->reference_code ?: 'Biên bản #'.$minute->id }} · {{ $minute->original_name }}</span>
                    <a href="{{ route('school-staff.review-minutes.show', $minute) }}" class="font-semibold text-blue-700 hover:underline">Xem và tải</a>
                </li>
            @empty
                <li class="text-slate-600">Chưa có biên bản liên kết kết quả hiện hành.</li>
            @endforelse
        </ul>

        <h3 class="mt-6 text-sm font-semibold text-slate-900">Yêu cầu hoàn thiện</h3>
        @forelse ($project->postReviewRequests as $item)
            <article class="mt-3 rounded-xl border border-slate-200 p-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold text-slate-900">Vòng {{ $item->round_number }} · Phiên bản yêu cầu {{ $item->revision_number }} ·
                        @if ($item->superseded_at) Đã bị thay thế
                        @elseif ($item->published_at && $latestResult?->getKey() !== $item->basis_review_result_id) Tạm dừng vì căn cứ công bố của yêu cầu không còn hiện hành
                        @elseif ($item->published_at) Đã công bố
                        @elseif ($publishablePostReviewRequestIds->contains($item->id)) Yêu cầu nội bộ đang hợp lệ
                        @else Không còn đủ căn cứ công bố @endif
                    </p>
                    @if ($item->superseded_at || ! $item->published_at)
                        @if ($item->superseded_at)
                            <p class="rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-700">Bản này được {{ $item->supersededBy->name }} thay thế lúc {{ $item->superseded_at->format('d/m/Y H:i') }}; nội dung cũ được giữ để tra cứu.</p>
                        @elseif ($publishablePostReviewRequestIds->contains($item->id))
                            <form method="POST" action="{{ route('school-staff.projects.post-review-requests.publish', [$project, $item]) }}" onsubmit="return window.confirm('Công bố yêu cầu này? Sinh viên chủ nhiệm sẽ nhìn thấy nội dung và nhận thông báo. Chọn Hủy để giữ yêu cầu nội bộ.');">
                                @csrf
                                <input type="hidden" name="ui_form" value="post-review">
                                <button type="submit" class="min-h-11 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Công bố cho sinh viên</button>
                            </form>
                        @else
                            <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900" role="status">Căn cứ hội đồng đã thay đổi hoặc không còn đủ điều kiện công bố. Yêu cầu nội bộ này chưa được gửi cho sinh viên.</p>
                        @endif
                    @endif
                </div>
                <p class="mt-2 whitespace-pre-wrap break-words text-slate-800">{{ $item->instructions }}</p>
                @if ($item->due_at)<p class="mt-2 text-slate-700">Hạn ghi nhận: {{ $item->due_at->format('d/m/Y H:i') }}</p>@endif
                @if ($completionReady && $item->superseded_at === null)
                    @php($used = $postReviewSubmissions->filter(fn ($submission) => $submission->request->round_number === $item->round_number)->count())
                    <p class="mt-2 text-slate-700">Đã nộp {{ $used }} lượt · Còn {{ max(0, $postReviewMaxAttempts - $used) }} lượt trong vòng</p>
                @endif
                @if ($item->internal_note)<p class="mt-2 whitespace-pre-wrap break-words text-slate-700">Ghi chú nội bộ: {{ $item->internal_note }}</p>@endif
                <p class="mt-2 text-xs text-slate-600">{{ $item->createdBy->name }} lập lúc {{ $item->created_at->format('d/m/Y H:i') }}.
                    @if ($item->published_at) {{ $item->publishedBy->name }} công bố lúc {{ $item->published_at->format('d/m/Y H:i') }}. @endif</p>
            </article>
        @empty
            <p class="mt-2 text-sm text-slate-600">Chưa có yêu cầu hoàn thiện sau hội đồng.</p>
        @endforelse

        @if ($canCreatePostReviewRequest || $replaceablePostReviewRequest)
            <form method="POST" action="{{ $replaceablePostReviewRequest ? route('school-staff.projects.post-review-requests.replace', [$project, $replaceablePostReviewRequest]) : route('school-staff.projects.post-review-requests.store', $project) }}" @if ($replaceablePostReviewRequest) onsubmit="return window.confirm('Bạn có chắc muốn tạo bản yêu cầu hoàn thiện thay thế? Bản cũ sẽ được giữ trong lịch sử, đánh dấu đã bị thay thế và bản mới vẫn thuộc cùng vòng hoàn thiện.');" @endif class="mt-5 space-y-3 rounded-xl border border-blue-200 p-4">
                @csrf
                <input type="hidden" name="ui_form" value="post-review">
                <h3 class="font-semibold text-slate-900">{{ $replaceablePostReviewRequest ? 'Lập bản thay thế trong vòng 1' : 'Lập yêu cầu nội bộ' }}</h3>
                @if ($replaceablePostReviewRequest)
                    <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Thao tác này giữ nguyên lịch sử bản cũ và tạo phiên bản yêu cầu mới trong cùng vòng 1. Bản cũ chỉ được đánh dấu thay thế khi lưu bản mới thành công.</p>
                @endif
                <p class="text-xs text-slate-600">Lưu yêu cầu chưa gửi thông báo. Công bố là bước riêng.</p>
                <div>
                    <label for="post-review-minute" class="block text-sm font-medium">Biên bản căn cứ</label>
                    <select id="post-review-minute" name="project_review_minute_id" required class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm">
                        <option value="">Chọn biên bản</option>
                        @foreach ($currentResultMinutes as $minute)
                            <option value="{{ $minute->id }}" @selected($oldMinuteId === (string) $minute->id)>{{ $minute->reference_code ?: 'Biên bản #'.$minute->id }}</option>
                        @endforeach
                    </select>
                    @error('project_review_minute_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="post-review-instructions" class="block text-sm font-medium">Nội dung cần hoàn thiện</label>
                    <textarea id="post-review-instructions" name="instructions" rows="4" required class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm">{{ $oldText('instructions') }}</textarea>
                    @error('instructions') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="post-review-due" class="block text-sm font-medium">Hạn (nếu có căn cứ)</label>
                    <input id="post-review-due" type="datetime-local" name="due_at" value="{{ $oldText('due_at') }}" class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm">
                    @error('due_at') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="post-review-internal" class="block text-sm font-medium">Ghi chú nội bộ (không hiển thị cho sinh viên)</label>
                    <textarea id="post-review-internal" name="internal_note" rows="2" class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm">{{ $oldText('internal_note') }}</textarea>
                    @error('internal_note') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $replaceablePostReviewRequest ? 'Tạo bản thay thế' : 'Lưu yêu cầu nội bộ' }}</button>
            </form>
        @endif

        @if ($completionReady)
            @error('post_review_basis') <p class="mt-3 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            @if ($latestResult?->publication?->completion_not_required_at)
                <div class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-950">
                    <p class="font-semibold">Hội đồng không yêu cầu hoàn thiện</p>
                    <p class="mt-2 whitespace-pre-wrap break-words">Căn cứ: {{ $latestResult->publication->completion_not_required_basis }}</p>
                    <p class="mt-2">{{ $completionConfirmedByName }} · {{ $latestResult->publication->completion_not_required_at->format('d/m/Y H:i') }}</p>
                </div>
            @elseif ($canConfirmPostReviewNotRequired)
                <form method="POST" action="{{ route('school-staff.projects.post-review-completion.not-required', [$project, $latestResult]) }}" class="mt-4 space-y-3 rounded-xl border border-slate-200 p-4 text-sm">
                    @csrf
                    <input type="hidden" name="ui_form" value="post-review">
                    <label class="block font-medium">Căn cứ hội đồng không yêu cầu hoàn thiện
                        <textarea name="basis" rows="2" required maxlength="10000" class="mt-1 block w-full rounded-lg border border-slate-300 p-2">{{ $oldText('basis') }}</textarea>
                    </label>
                    @error('basis') <p class="text-red-700" role="alert">{{ $message }}</p> @enderror
                    <button type="submit" class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Xác nhận không cần hoàn thiện</button>
                </form>
            @endif

            @include('school-staff.projects.partials.post-review-inspection')
        @endif
    @endunless
</section>
