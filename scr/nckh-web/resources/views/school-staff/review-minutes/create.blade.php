@extends('layouts.portal')

@section('title', 'Lưu biên bản xét duyệt')

@section('content')
    @php
        $oldText = function (string $field): string {
            $value = old($field);

            return is_string($value) ? $value : '';
        };
        $oldResultIds = old('review_result_ids', []);
        $selectedResultIds = is_array($oldResultIds)
            ? array_map(
                'strval',
                array_filter($oldResultIds, fn ($id) => is_int($id) || (is_string($id) && ctype_digit($id))),
            )
            : [];
    @endphp
    <div class="mx-auto max-w-4xl space-y-5">
        <a href="{{ route('school-staff.projects.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Danh sách hồ sơ</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Lưu biên bản xét duyệt đã có</h1>
            <p class="mt-2 text-sm text-slate-600">Một biên bản có thể liên kết nhiều kết quả hội đồng hiện hành. Biên bản được lưu riêng tư và chỉ cán bộ NCKH có thể tải.</p>
        </div>
        @error('review_minute') <p class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">{{ $message }}</p> @enderror
        @if ($errors->any()) <p class="rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">Vui lòng kiểm tra lại biểu mẫu và chọn lại tệp.</p> @endif
        <form method="POST" action="{{ route('school-staff.review-minutes.store') }}" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf
            <fieldset>
                <legend class="text-sm font-semibold text-slate-900">Kết quả hội đồng liên quan</legend>
                <div class="mt-3 max-h-72 space-y-2 overflow-y-auto">
                    @forelse ($results as $result)
                        <label class="flex min-w-0 items-start gap-3 rounded-xl border border-slate-200 p-3 text-sm">
                            <input type="checkbox" name="review_result_ids[]" value="{{ $result->id }}" @checked(in_array((string) $result->id, $selectedResultIds, true)) class="mt-1">
                            <span class="min-w-0 break-words">Hồ sơ #{{ $result->project_id }} · {{ $result->project->title }} · kết quả phiên bản {{ $result->version_number }} ({{ $result->outcome->label() }})</span>
                        </label>
                    @empty
                        <p class="text-slate-600">Chưa có kết quả hội đồng hiện hành để liên kết.</p>
                    @endforelse
                </div>
                @error('review_result_ids') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="reference_code" class="block text-sm font-medium">Số/ký hiệu (nếu có)</label><input id="reference_code" name="reference_code" value="{{ $oldText('reference_code') }}" maxlength="100" class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm"></div>
                <div><label for="source_reference" class="block text-sm font-medium">Nguồn biên bản (nếu có)</label><input id="source_reference" name="source_reference" value="{{ $oldText('source_reference') }}" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm"></div>
                <div><label for="meeting_on" class="block text-sm font-medium">Ngày họp (nếu có)</label><input id="meeting_on" type="date" name="meeting_on" value="{{ $oldText('meeting_on') }}" class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm"></div>
                <div><label for="meeting_location" class="block text-sm font-medium">Địa điểm (nếu có)</label><input id="meeting_location" name="meeting_location" value="{{ $oldText('meeting_location') }}" maxlength="500" class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm"></div>
            </div>
            <div>
                <label for="minute_file" class="block text-sm font-medium">Tệp biên bản</label>
                <input id="minute_file" type="file" name="minute_file" accept=".pdf,.docx" required class="mt-1 w-full rounded-lg border border-slate-300 p-2.5 text-sm">
                <p class="mt-1 text-xs text-slate-600">Tạm chấp nhận PDF hoặc DOCX tối đa 10 MiB để bảo vệ tệp; định dạng chính thức cần xác minh.</p>
                @error('minute_file') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <button type="submit" @disabled($results->isEmpty()) class="min-h-11 rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50">Lưu biên bản</button>
        </form>
    </div>
@endsection
