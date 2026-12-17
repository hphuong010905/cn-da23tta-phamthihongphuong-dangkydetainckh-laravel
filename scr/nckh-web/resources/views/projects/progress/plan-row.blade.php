<fieldset class="space-y-2 rounded-lg border border-slate-300 p-3" data-plan-row>
    <legend class="px-1 text-sm font-semibold" data-plan-label>Mốc {{ is_int($index) ? $index + 1 : '' }}</legend>
    <x-projects.execution-input name="milestones[{{ $index }}][title]" old-key="milestones.{{ $index }}.title" label="Tên mốc" maxlength="255" required />
    <x-projects.execution-input name="milestones[{{ $index }}][description]" old-key="milestones.{{ $index }}.description" label="Công việc dự kiến" maxlength="5000" required />
    <x-projects.execution-input name="milestones[{{ $index }}][expected_output]" old-key="milestones.{{ $index }}.expected_output" label="Sản phẩm dự kiến" maxlength="5000" />
    <div class="grid gap-2 sm:grid-cols-2">
        <x-projects.execution-input name="milestones[{{ $index }}][planned_start_on]" old-key="milestones.{{ $index }}.planned_start_on" label="Ngày bắt đầu" type="date" required />
        <x-projects.execution-input name="milestones[{{ $index }}][planned_due_on]" old-key="milestones.{{ $index }}.planned_due_on" label="Hạn hoàn thành" type="date" required />
    </div>
    <button type="button" data-remove-milestone class="text-sm font-semibold text-red-700">Bỏ mốc</button>
</fieldset>
