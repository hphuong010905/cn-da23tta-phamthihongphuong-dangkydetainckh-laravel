@props(['label', 'value', 'icon', 'description'])

<article class="flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
        <x-prototype.icon :name="$icon" class="size-6" />
    </span>
    <div>
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        <p class="mt-1 text-3xl font-semibold tracking-tight text-slate-900">{{ $value }}</p>
        <p class="mt-1 text-xs leading-5 text-slate-500">{{ $description }}</p>
    </div>
</article>
