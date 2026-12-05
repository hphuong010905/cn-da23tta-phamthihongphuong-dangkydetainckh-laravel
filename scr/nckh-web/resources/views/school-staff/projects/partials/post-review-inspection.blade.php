@if ($postReviewSubmissions->isNotEmpty())
    <h3 class="mt-6 font-semibold text-slate-900">Lịch sử nộp và kiểm tra</h3>
    @error('post_review_inspection') <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
    <div class="mt-3 space-y-3">
        @foreach ($postReviewSubmissions as $submission)
            @php($canInspect = $inspectablePostReviewSubmission?->id === $submission->id)
            @include('projects.post-review-submission', ['staff' => true, 'openContent' => $canInspect,
                'pendingLabel' => $canInspect ? null : 'Tạm dừng kiểm tra lượt nộp này'])
            @if ($canInspect)
                <form method="POST" action="{{ route('school-staff.projects.post-review-submissions.inspect', [$project, $submission->request, $submission]) }}" class="space-y-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm">
                    @csrf
                    <input type="hidden" name="ui_form" value="post-review">
                    <h4 class="font-semibold">Ghi kết quả kiểm tra lượt {{ $submission->attempt_number }}</h4>
                    <label class="block font-medium">Đối chiếu nội dung khai báo với tệp
                        <select name="content_matches_file" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white p-2">
                            <option value="">Chọn kết quả đối chiếu</option>
                            <option value="1" @selected($oldText('content_matches_file') === '1')>Khớp</option>
                            <option value="0" @selected($oldText('content_matches_file') === '0')>Không khớp</option>
                        </select>
                    </label>
                    @error('content_matches_file') <p class="text-red-700" role="alert">{{ $message }}</p> @enderror
                    <label class="block font-medium">Kết quả xử lý
                        <select name="decision" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white p-2">
                            <option value="">Chọn kết quả kiểm tra</option>
                            <option value="accept" @selected($oldText('decision') === 'accept')>Xác nhận hoàn thiện</option>
                            <option value="reject" @selected($oldText('decision') === 'reject')>Ghi nhận chưa đáp ứng</option>
                        </select>
                    </label>
                    @error('decision') <p class="text-red-700" role="alert">{{ $message }}</p> @enderror
                    <p class="text-slate-600">Hồ sơ chưa đáp ứng chỉ được nộp lại khi còn hạn và còn lượt.</p>
                    <label class="block font-medium">Nhận xét gửi chủ nhiệm. Bắt buộc nêu lý do nếu hồ sơ chưa đáp ứng.
                        <textarea name="discrepancy_note" rows="3" maxlength="10000" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white p-2">{{ $oldText('discrepancy_note') }}</textarea>
                    </label>
                    @error('discrepancy_note') <p class="text-red-700" role="alert">{{ $message }}</p> @enderror
                    <label class="block font-medium">Ghi chú nội bộ
                        <textarea name="internal_note" rows="2" maxlength="10000" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white p-2">{{ $oldText('internal_note') }}</textarea>
                    </label>
                    @error('internal_note') <p class="text-red-700" role="alert">{{ $message }}</p> @enderror
                    <button type="submit" class="min-h-11 rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Lưu kết quả kiểm tra</button>
                </form>
            @endif
        @endforeach
    </div>
@endif
