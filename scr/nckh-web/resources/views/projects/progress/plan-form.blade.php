<details class="rounded-xl bg-slate-50 p-3" @if(old('milestones')) open @endif>
    <summary class="cursor-pointer text-sm font-semibold text-blue-700">Nộp kế hoạch</summary>
    <form method="POST" action="{{ route('progress.plans.store', $project) }}" class="mt-3 space-y-3" data-progress-plan>
        @csrf
        <input type="hidden" name="previous_plan_id" value="{{ $plans->first()?->id ?? 0 }}">
        <div data-plan-milestones class="space-y-3">
            @php
                $inputMilestones = old('milestones');
                $rows = is_array($inputMilestones) && $inputMilestones !== [] ? array_values(array_slice($inputMilestones, 0, 30)) : [null];
            @endphp
            @foreach ($rows as $index => $_)
                @include('projects.progress.plan-row', ['index' => $index])
            @endforeach
        </div>
        <template data-plan-template>
            @include('projects.progress.plan-row', ['index' => '__number__'])
        </template>
        <div class="flex flex-wrap gap-2">
            <button type="button" data-add-milestone class="rounded-lg border border-blue-300 px-3 py-2 text-sm font-semibold text-blue-700">Thêm mốc</button>
            <button class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white">Gửi kế hoạch</button>
        </div>
    </form>
</details>
