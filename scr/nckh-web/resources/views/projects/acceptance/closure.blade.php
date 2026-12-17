<section class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
    <h2 class="font-semibold">Văn bản thẩm quyền và đóng đề tài</h2>
    @if ($authorization)
        <a class="text-sm font-semibold text-blue-700" href="{{ route('acceptance.download-authority', [$project, $authorization->decision_link_id]) }}">Tải quyết định cho phép nghiệm thu lại</a>
    @endif
    <details class="rounded-lg bg-slate-50 p-3">
        <summary class="cursor-pointer font-semibold">Ghi nhận văn bản thẩm quyền</summary>
        <form class="mt-2 space-y-2 text-sm" method="POST" enctype="multipart/form-data" action="{{ route('acceptance.authority', $project) }}">
            @csrf
            <label class="block font-medium">Loại quyết định
                <select name="purpose" class="mt-1 w-full rounded-lg border border-slate-300 p-2">
                    @if($project->lifecycle_stage === 'acceptance_failed' && ! $authorization)
                        <option value="acceptance_reexamination">Cho phép nghiệm thu lại</option>
                    @endif
                    @foreach (\App\Services\Projects\ProjectAcceptance::CLOSURES as $type => $label)
                        @if ($type !== 'closed_unsuccessful' || $project->lifecycle_stage === 'acceptance_failed')
                            <option value="{{ $type }}">{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
            @include('projects.acceptance.decision-fields')
            <button class="rounded-lg bg-blue-700 px-3 py-2 font-semibold text-white">Lưu văn bản</button>
        </form>
    </details>
    <details class="rounded-lg bg-slate-50 p-3">
        <summary class="cursor-pointer font-semibold text-red-800">Ghi nhận đóng đề tài</summary>
        <form class="mt-2 space-y-2 text-sm" method="POST" action="{{ route('acceptance.close', $project) }}">
            @csrf
            <label class="block font-medium">Hình thức đóng
                <select name="closure" class="mt-1 w-full rounded-lg border border-slate-300 p-2">
                    @foreach (\App\Services\Projects\ProjectAcceptance::CLOSURES as $type => $label)
                        @if ($type !== 'closed_unsuccessful' || $project->lifecycle_stage === 'acceptance_failed')
                            <option value="{{ $type }}">{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
            </label>
            <label class="block font-medium">Văn bản đã ghi nhận
                <select name="decision_link_id" class="mt-1 w-full rounded-lg border border-slate-300 p-2">
                    <option value="">Nhập căn cứ bên dưới</option>
                    @foreach ($authorities as $link)
                        <option value="{{ $link->id }}">{{ $link->decision->decision_number }} · {{ \App\Services\Projects\ProjectAcceptance::CLOSURES[$link->decision->decision_type] }}</option>
                    @endforeach
                </select>
            </label>
            <x-projects.extension-note name="authority_reference" label="Số và căn cứ có thẩm quyền nếu chưa liên kết văn bản" />
            <p class="text-slate-600">Đóng do Không đạt cần chọn văn bản đã ghi nhận.</p>
            <x-projects.extension-note name="reason" label="Lý do đóng đề tài" required />
            <label class="flex items-start gap-2"><input type="checkbox" name="confirm_closure" value="1" required class="mt-1"> Xác nhận đóng theo căn cứ đã ghi.</label>
            <button class="rounded-lg bg-red-700 px-3 py-2 font-semibold text-white">Xác nhận đóng đề tài</button>
        </form>
    </details>
</section>
