            @if ($project->reviewResults->isNotEmpty())
                <ol class="mt-3 space-y-3 text-sm">
                    @foreach ($project->reviewResults as $result)
                        <li class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="font-semibold text-slate-900">{{ $result->version_number === 1 ? 'Ghi nhận ban đầu' : 'Phiên bản lịch sử '.$result->version_number }} · {{ $result->outcome->label() }}</p>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $result->publication ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-900' }}">{{ $result->publication ? 'Đã công bố' : ($result->isEditableDraft() ? 'Chưa công bố' : 'Bản lưu cũ · Chỉ xem') }}</span>
                            </div>
                            <p class="mt-2">Ngày đánh giá: {{ $result->reviewed_on->format('d/m/Y') }}</p>
                            <p class="mt-1 whitespace-pre-wrap break-words">Kết luận: {{ $result->conclusion }}</p>
                            @if ($result->recommendation_note)<p class="mt-1 whitespace-pre-wrap break-words">Nhận xét/đề nghị: {{ $result->recommendation_note }}</p>@endif
                            <p class="mt-1 break-words">Căn cứ (nội bộ): {{ $result->source_reference }}</p>
                            @if ($result->correction_reason)<p class="mt-1 whitespace-pre-wrap break-words">Lý do hiệu chỉnh (nội bộ): {{ $result->correction_reason }}</p>@endif
                            <p class="mt-2 text-xs text-slate-600">{{ $result->recordedBy->name }} ghi nhận lúc {{ $result->recorded_at->format('d/m/Y H:i') }}</p>
                            @if ($result->publication)<p class="mt-1 text-xs text-slate-600">{{ $result->publication->publishedBy->name }} công bố lúc {{ $result->publication->published_at->format('d/m/Y H:i') }}</p>@endif
                            @if ($result->publication?->completion_not_required_at)
                                <p class="mt-2 whitespace-pre-wrap break-words">Xác nhận không cần hoàn thiện lúc {{ $result->publication->completion_not_required_at->format('d/m/Y H:i') }}. Căn cứ: {{ $result->publication->completion_not_required_basis }}</p>
                            @endif
                            @include('school-staff.projects.partials.review-result-attachments')
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-3 text-sm text-slate-600">Chưa có kết quả hội đồng được ghi nhận.</p>
            @endif
