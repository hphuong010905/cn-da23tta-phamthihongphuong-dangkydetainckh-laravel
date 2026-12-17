@extends('layouts.portal')

@section('title', 'Hồ sơ đề tài #' . $project->id)

@section('content')
    <div class="mx-auto max-w-6xl">
    <a href="{{ route('student.projects.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Hồ sơ của tôi</a>
    <a href="{{ route('execution.show', $project) }}" class="ml-4 inline-block text-sm font-semibold text-blue-700 hover:underline">Văn bản và thực hiện</a>
    <div class="mt-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-700">Hồ sơ #{{ $project->id }}</p>
            <h1 class="mt-2 break-words text-2xl font-bold text-slate-900 sm:text-3xl">{{ $project->title }}</h1>
            <p class="mt-2 text-sm text-slate-600">Gửi lúc {{ $project->submitted_at->format('d/m/Y H:i') }}</p>
        </div>
        <x-site.project-status :status="$project->status" class="py-2 text-sm" />
    </div>

    @if ($project->status === \App\Enums\ProjectStatus::SupplementationRequested && $project->openRevisionRequest)
        <section class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">
            <h2 class="text-lg font-semibold text-amber-900">Hồ sơ cần bổ sung</h2>
            <p class="mt-2 whitespace-pre-wrap break-words text-sm text-amber-900">{{ $project->openRevisionRequest->note }}</p>
            <p class="mt-2 text-xs text-amber-800">Yêu cầu lúc {{ $project->openRevisionRequest->requested_at->format('d/m/Y H:i') }}</p>

            <form method="POST" action="{{ route('student.projects.revisions.store', $project) }}" enctype="multipart/form-data" class="mt-5 space-y-3 border-t border-amber-200 pt-5">
                @csrf
                <div>
                    <label for="proposal_file" class="block text-sm font-medium text-amber-900">Tệp thuyết minh mới (PDF hoặc DOCX, tối đa 10 MiB)</label>
                    <input id="proposal_file" name="proposal_file" type="file" accept=".pdf,.docx" required class="mt-2 block w-full min-w-0 rounded-xl border border-amber-300 bg-white p-2.5 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 focus:outline-2 focus:outline-blue-600">
                    @error('proposal_file') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Nộp hồ sơ bổ sung</button>
            </form>
        </section>
    @endif

    @if ($project->status === \App\Enums\ProjectStatus::Received)
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="review-schedule-title">
            <h2 id="review-schedule-title" class="text-lg font-semibold text-slate-900">Lịch thẩm định</h2>
            @if ($activeSchedule)
                <p class="mt-3 text-xl font-semibold text-blue-900">{{ $activeSchedule->scheduled_at->format('d/m/Y H:i') }}</p>
                <p class="mt-1 break-words text-sm text-slate-700">Địa điểm: {{ $activeSchedule->location }}</p>
                @if ($activeSchedule->event_type === \App\Enums\ReviewScheduleEventType::Scheduled && filled($activeSchedule->note))
                    <div class="mt-3 rounded-xl bg-blue-50 p-3">
                        <p class="text-sm font-semibold text-blue-900">Ghi chú từ cán bộ NCKH</p>
                        <p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-700">{{ $activeSchedule->note }}</p>
                    </div>
                @endif
                <p class="mt-2 text-xs text-slate-600">Giờ Việt Nam. Lịch do cán bộ NCKH ghi nhận; vui lòng theo dõi nếu có thay đổi.</p>
            @elseif ($latestSchedule)
                <p class="mt-3 font-semibold text-amber-900">Lịch đã hủy</p>
                <p class="mt-1 text-sm text-slate-700">Hiện chưa có lịch thẩm định mới.</p>
            @else
                <p class="mt-3 text-sm text-slate-600">Chưa có lịch thẩm định.</p>
            @endif
        </section>
    @endif

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="review-result-title">
        <h2 id="review-result-title" class="text-lg font-semibold text-slate-900">Kết quả thẩm định của hội đồng</h2>
        @if ($publishedResult)
            <span class="mt-4 inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $publishedResult->outcome === \App\Enums\ReviewOutcome::Passed ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">{{ $publishedResult->outcome->label() }}</span>
            <p class="mt-3 text-sm text-slate-700">Ngày đánh giá: {{ $publishedResult->reviewed_on->format('d/m/Y') }}</p>
            <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-800">Kết luận: {{ $publishedResult->conclusion }}</p>
            @if ($publishedResult->recommendation_note)
                <p class="mt-3 whitespace-pre-wrap break-words text-sm text-slate-800">Nhận xét/đề nghị gửi sinh viên: {{ $publishedResult->recommendation_note }}</p>
            @endif
        @else
            <p class="mt-3 text-sm text-slate-600">Chưa có kết quả thẩm định được công bố.</p>
        @endif
        <p class="mt-4 text-xs text-slate-600">Đây là kết quả đánh giá của hội đồng, chưa phải quyết định phê duyệt hoặc giao nhiệm vụ chính thức.</p>
    </section>

    @if ($publishedPostReviewRequests->isNotEmpty() || $postReviewSubmissions->isNotEmpty() || $completionNotRequired)
        <section id="post-review" class="mt-6 rounded-2xl border border-blue-200 bg-blue-50 p-5 sm:p-6" aria-labelledby="post-review-title">
            <h2 id="post-review-title" class="text-lg font-semibold text-blue-950">Yêu cầu hoàn thiện thuyết minh sau hội đồng</h2>
            @if ($completionNotRequired)
                <p class="mt-3 text-sm font-medium text-emerald-800">Cán bộ đã xác nhận kết quả hội đồng hiện hành không yêu cầu hoàn thiện.</p>
            @endif
            @error('post_review_submission') <p class="mt-3 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            @error('expected_attempt') <p class="mt-3 text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
            @foreach ($publishedPostReviewRequests as $item)
                @php($progress = $postReviewProgress->get($item->id))
                <div class="mt-4 border-t border-blue-200 pt-4 text-sm text-slate-800">
                    <p class="font-semibold">Vòng {{ $item->round_number }} · công bố lúc {{ $item->published_at->format('d/m/Y H:i') }}</p>
                    <p class="mt-2 whitespace-pre-wrap break-words">{{ $item->instructions }}</p>
                    <p class="mt-2">Hạn nộp: {{ $item->due_at?->format('d/m/Y H:i') ?? 'Chưa ghi nhận' }}</p>
                    @if ($progress)
                        <p class="mt-2 font-medium">Đã nộp {{ $progress['used'] }} lượt · Còn {{ $progress['remaining'] }} lượt</p>
                        @if ($project->documents->contains('id', $item->baseline_document_id))
                            <a class="mt-2 inline-block font-medium text-blue-700 hover:underline" href="{{ route('student.projects.documents.download', [$project, $item->baseline_document_id]) }}">Tải tệp thuyết minh làm căn cứ</a>
                        @endif
                        @if ($progress['block'])
                            <p class="mt-3 rounded-lg bg-white p-3 text-slate-800" role="status">{{ $progress['block'] }}</p>
                        @else
                            @include('student.projects.partials.post-review-form')
                        @endif
                    @else
                        <p class="mt-3 text-slate-600">Chức năng nộp bản hoàn thiện chưa sẵn sàng.</p>
                    @endif
                </div>
            @endforeach
            @if ($postReviewSubmissions->isNotEmpty())
                <h3 class="mt-5 font-semibold text-slate-900">Lịch sử nộp và kiểm tra</h3>
                <div class="mt-3 space-y-3">
                    @foreach ($postReviewSubmissions as $submission)
                        @include('projects.post-review-submission', ['staff' => false,
                            'pendingLabel' => $submission->request->superseded_at ? 'Yêu cầu đã được thay thế'
                                : (($postReviewProgress->get($submission->project_post_review_request_id)['current'] ?? false)
                                    ? null : 'Tạm dừng kiểm tra lượt nộp này')])
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Người tham gia</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div><dt class="font-semibold text-slate-700">Chủ nhiệm</dt><dd class="mt-1 break-words text-slate-600">{{ $project->principalStudent->name }} ({{ $project->principalStudent->email }})</dd></div>
                <div><dt class="font-semibold text-slate-700">Giảng viên hướng dẫn</dt><dd class="mt-1 break-words text-slate-600">{{ $project->supervisorLecturer->name }} ({{ $project->supervisorLecturer->email }})</dd></div>
            </dl>
            <h3 class="mt-6 text-sm font-semibold text-slate-700">Thành viên bổ sung</h3>
            <ul class="mt-2 space-y-2 text-sm text-slate-600">
                @forelse ($project->members as $member)
                    <li class="break-words rounded-lg bg-slate-50 px-3 py-2">{{ $member->name }} · {{ $member->email }}@if ($member->student_code) · {{ $member->student_code }} @endif</li>
                @empty
                    <li>Không có thành viên bổ sung.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Tệp thuyết minh</h2>
            @if ($currentDocument)
                <p class="mt-4 break-all text-sm font-medium text-slate-800">{{ $currentDocument->original_name }}</p>
                <p class="mt-1 text-xs text-slate-600">Phiên bản {{ $currentDocument->version_number }} · {{ number_format($currentDocument->size_bytes / 1024, 1) }} KiB</p>
                <a href="{{ route('student.projects.documents.download', [$project, $currentDocument]) }}" class="mt-5 inline-flex w-full justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 sm:w-auto">Tải tệp</a>
            @else
                <p class="mt-4 text-sm text-slate-600">Không tìm thấy thông tin tệp.</p>
            @endif
            @if ($project->documents->count() > 1)
                <h3 class="mt-6 border-t border-slate-200 pt-4 text-sm font-semibold text-slate-700">Các phiên bản trước</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($project->documents->sortByDesc('version_number')->skip(1) as $document)
                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2">
                            <span class="min-w-0 break-all text-slate-700">Phiên bản {{ $document->version_number }} · {{ $document->original_name }}</span>
                            <a href="{{ route('student.projects.documents.download', [$project, $document]) }}" class="font-semibold text-blue-700 hover:underline">Tải tệp</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    </div>
@endsection
