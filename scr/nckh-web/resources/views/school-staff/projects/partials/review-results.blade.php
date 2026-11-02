        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="review-result-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="review-result-title" class="text-lg font-semibold text-slate-900">Kết quả thẩm định của hội đồng</h2>
                @if ($latestResult)
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $latestResult->publication ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ $latestResult->publication ? 'Đã công bố' : 'Chưa công bố' }}</span>
                @endif
            </div>
            <p class="mt-2 text-sm text-slate-600">Cán bộ ghi nhận kết quả đã có từ hội đồng. Kết quả Đạt không phải quyết định phê duyệt hoặc giao nhiệm vụ chính thức.</p>
            @error('review_result') <p class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p> @enderror
            @if (in_array($openForm, ['result-create', 'result-correct', 'result-publish'], true))
                @error('expected_version') <p class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $message }}</p> @enderror
            @endif

            @if ($latestResult)
                @if (! $latestResult->publication && $latestPublishedResult)
                    <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm font-medium text-amber-900">Có bản hiệu chỉnh chưa công bố. Sinh viên vẫn đang xem kết quả đã công bố trước đó.</p>
                @endif
                <div class="mt-4 min-w-0 rounded-xl bg-slate-50 p-4 text-sm text-slate-800">
                    <h3 class="font-semibold text-slate-900">Kết quả nội bộ hiện hành: {{ $latestResult->outcome->label() }}</h3>
                    <p class="mt-2">Ngày đánh giá: {{ $latestResult->reviewed_on->format('d/m/Y') }}</p>
                    <p class="mt-2 whitespace-pre-wrap break-words">Kết luận: {{ $latestResult->conclusion }}</p>
                    @if ($latestResult->recommendation_note)<p class="mt-2 whitespace-pre-wrap break-words">Nhận xét/đề nghị gửi sinh viên: {{ $latestResult->recommendation_note }}</p>@endif
                    <p class="mt-2 break-words">Tham chiếu căn cứ (nội bộ): {{ $latestResult->source_reference }}</p>
                    @if ($latestResult->reviewedDocument)<p class="mt-2 break-all">Tệp được đánh giá: phiên bản {{ $latestResult->reviewedDocument->version_number }} · {{ $latestResult->reviewedDocument->original_name }}</p>@endif
                    <p class="mt-2 text-xs text-slate-600">{{ $latestResult->recordedBy->name }} ghi nhận lúc {{ $latestResult->recorded_at->format('d/m/Y H:i') }}.</p>
                    @if ($latestResult->publication)<p class="mt-1 text-xs text-emerald-800">{{ $latestResult->publication->publishedBy->name }} công bố lúc {{ $latestResult->publication->published_at->format('d/m/Y H:i') }}.</p>@endif
                </div>
                @if (! $latestResult->publication && $project->status === \App\Enums\ProjectStatus::Received)
                    <details id="result-publish-form" class="mt-4 rounded-xl border border-emerald-200 p-3" @if ($openForm === 'result-publish') open @endif>
                        <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-emerald-800 hover:bg-emerald-50">Công bố cho sinh viên</summary>
                    <form method="POST" action="{{ route('school-staff.projects.review-results.publish', [$project, $latestResult]) }}" class="mt-3 border-t border-emerald-200 pt-3">
                        @csrf
                        <input type="hidden" name="ui_form" value="result-publish">
                        <input type="hidden" name="expected_version" value="{{ $openForm === 'result-publish' ? old('expected_version', $latestResult->version_number) : $latestResult->version_number }}">
                        <p class="mb-3 text-sm text-slate-700">Sinh viên chủ nhiệm sẽ xem kết quả hiện hành và nhận thông báo.</p>
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 sm:w-auto">Xác nhận công bố cho sinh viên</button>
                    </form>
                    </details>
                @endif
                @if ($project->status === \App\Enums\ProjectStatus::Received)
                    <details id="result-correct-form" class="mt-4 rounded-xl border border-slate-200 p-3" @if ($openForm === 'result-correct') open @endif>
                        <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">Hiệu chỉnh kết quả</summary>
                        <p class="mt-3 border-t border-slate-200 pt-3 text-sm text-slate-600">Bản cũ được giữ trong lịch sử. Bản hiệu chỉnh phải được công bố riêng để sinh viên xem.</p>
                        @include('school-staff.projects.partials.review-result-form')
                    </details>
                @endif
            @elseif ($project->status === \App\Enums\ProjectStatus::Received)
                <p class="mt-3 text-sm text-slate-600">Chưa ghi nhận kết quả hội đồng.</p>
                <details id="result-create-form" class="mt-4 rounded-xl border border-slate-200 p-3" @if ($openForm === 'result-create') open @endif>
                    <summary class="min-h-11 cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-blue-700 hover:bg-blue-50">Ghi kết quả hội đồng</summary>
                    @include('school-staff.projects.partials.review-result-form')
                </details>
            @else
                <p class="mt-3 text-sm text-slate-600">Cần tiếp nhận hồ sơ trước khi ghi kết quả hội đồng.</p>
            @endif

        </section>
