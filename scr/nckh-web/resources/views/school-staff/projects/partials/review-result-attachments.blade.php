@if ($resultAttachmentsReady)
    <div data-result-attachments-for="{{ $result->id }}" class="mt-3 min-w-0 rounded-xl border border-slate-200 bg-white p-3 text-sm">
        <p class="font-semibold text-slate-800">Chứng cứ phiên bản {{ $result->version_number }} · {{ $result->attachments->count() }} tệp</p>
        @if ($result->attachments->isEmpty())
            <p class="mt-1 text-slate-600">Chưa có tệp chứng cứ đính kèm.</p>
        @else
            <ul class="mt-2 space-y-2">
                @foreach ($result->attachments as $attachment)
                    <li class="min-w-0 break-words">
                        <span class="font-medium text-slate-700">{{ $attachment->type->label() }}:</span>
                        <a href="{{ route('school-staff.projects.review-results.attachments.download', [$project, $result, $attachment]) }}" class="min-h-11 rounded text-blue-700 underline decoration-blue-300 underline-offset-2 hover:text-blue-900">{{ $attachment->original_name }}</a>
                        <p class="mt-1 text-xs text-slate-600">{{ number_format($attachment->size_bytes / 1024, 1) }} KiB · {{ $attachment->uploadedBy->name }} · <time datetime="{{ $attachment->uploaded_at->toIso8601String() }}">{{ $attachment->uploaded_at->format('d/m/Y H:i') }}</time></p>
                        @if ($latestResult?->getKey() === $result->getKey() && ! $result->publication)
                            <form method="POST" action="{{ route('school-staff.projects.review-results.attachments.destroy', [$project, $result, $attachment]) }}" class="mt-1">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="ui_form" value="result-attachments">
                                <button type="submit" class="min-h-11 rounded-lg px-2 text-sm font-semibold text-red-700 hover:bg-red-50" onclick="return confirm('Xóa tệp chứng cứ khỏi bản chưa công bố?')">Xóa tệp nháp</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
