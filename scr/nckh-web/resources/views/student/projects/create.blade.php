@extends('layouts.portal')

@section('title', 'Đăng ký đề tài')

@section('content')
    <div class="mx-auto max-w-5xl">
    <div class="mb-6">
        <a href="{{ route('student.projects.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Hồ sơ của tôi</a>
        <p class="mt-5 text-xs font-semibold uppercase tracking-widest text-blue-700">Khu vực sinh viên</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">Đăng ký đề tài</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Biểu mẫu tối thiểu trong lúc chờ mẫu chính thức. Chỉ tạo hồ sơ sau khi bạn nhấn “Gửi đăng ký” và hệ thống lưu thành công; không có chức năng lưu nháp.</p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">Vui lòng kiểm tra lại các trường được đánh dấu. Tệp cần được chọn lại sau khi sửa lỗi.</div>
    @endif

    <form method="POST" action="{{ route('student.projects.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Thông tin đề tài</h2>
            <div class="mt-5">
                <label for="title" class="block text-sm font-semibold">Tên đề tài <span class="text-red-700">*</span></label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="255" required class="mt-2 w-full min-w-0 rounded-xl border border-slate-300 px-4 py-3 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                @error('title') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="mt-5">
                <label for="supervisor_lecturer_id" class="block text-sm font-semibold">Giảng viên hướng dẫn <span class="text-red-700">*</span></label>
                <select id="supervisor_lecturer_id" name="supervisor_lecturer_id" required class="mt-2 w-full min-w-0 rounded-xl border border-slate-300 bg-white px-4 py-3 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                    <option value="">Chọn giảng viên</option>
                    @foreach ($lecturers as $lecturer)
                        <option value="{{ $lecturer->id }}" @selected((string) old('supervisor_lecturer_id') === (string) $lecturer->id)>{{ $lecturer->name }} ({{ $lecturer->email }})</option>
                    @endforeach
                </select>
                @if ($lecturers->isEmpty()) <p class="mt-2 text-sm text-red-700">Chưa có tài khoản giảng viên đủ điều kiện. Bạn chưa thể gửi hồ sơ.</p> @endif
                @error('supervisor_lecturer_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Nhóm nghiên cứu</h2>
            <p class="mt-2 text-sm text-slate-600">Bạn là chủ nhiệm theo tài khoản đang đăng nhập. Có thể khai báo tối đa 4 thành viên bổ sung; thành viên không cần có tài khoản hệ thống.</p>
            <p class="mt-3 break-words rounded-xl bg-blue-50 px-4 py-3 text-sm text-slate-700">Chủ nhiệm: <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                @for ($index = 0; $index < 4; $index++)
                    <fieldset class="min-w-0 rounded-xl border border-slate-200 p-4">
                        <legend class="px-1 text-sm font-semibold text-slate-700">Thành viên bổ sung {{ $index + 1 }} <span class="font-normal text-slate-500">(không bắt buộc)</span></legend>
                        <div class="mt-2 space-y-3">
                            <div>
                                <label for="member-{{ $index }}-name" class="block text-sm font-medium">Họ tên</label>
                                <input id="member-{{ $index }}-name" name="members[{{ $index }}][name]" value="{{ old('members.'.$index.'.name') }}" type="text" maxlength="255" class="mt-1 w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                                @error('members.'.$index.'.name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="member-{{ $index }}-email" class="block text-sm font-medium">Email</label>
                                <input id="member-{{ $index }}-email" name="members[{{ $index }}][email]" value="{{ old('members.'.$index.'.email') }}" type="email" maxlength="255" class="mt-1 w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                                @error('members.'.$index.'.email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="member-{{ $index }}-code" class="block text-sm font-medium">Mã sinh viên (nếu có)</label>
                                <input id="member-{{ $index }}-code" name="members[{{ $index }}][student_code]" value="{{ old('members.'.$index.'.student_code') }}" type="text" maxlength="50" class="mt-1 w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2.5 text-base focus:border-blue-600 focus:outline-2 focus:outline-blue-600">
                                @error('members.'.$index.'.student_code') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>
                @endfor
            </div>
            @error('members') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-xl font-semibold text-slate-900">Tệp thuyết minh</h2>
            <p class="mt-2 text-sm text-slate-600">Tạm chấp nhận một tệp PDF hoặc DOCX, tối đa 10 MiB. Tệp được lưu riêng tư khi gửi thành công.</p>
            <label for="proposal_file" class="mt-5 block text-sm font-semibold">Chọn tệp <span class="text-red-700">*</span></label>
            <input id="proposal_file" name="proposal_file" type="file" accept=".pdf,.docx" required class="mt-2 block w-full min-w-0 rounded-xl border border-slate-300 bg-white text-sm file:mr-4 file:border-0 file:bg-blue-50 file:px-4 file:py-3 file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
            @error('proposal_file') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </section>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="text-xs text-slate-600">Gửi đăng ký sẽ tạo hồ sơ ngay. Không có bước lưu nháp.</p>
            <button type="submit" @disabled($lecturers->isEmpty()) class="w-full rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">Gửi đăng ký</button>
        </div>
    </form>
    </div>
@endsection
