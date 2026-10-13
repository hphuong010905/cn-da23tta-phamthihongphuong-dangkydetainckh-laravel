@props(['inverse' => false])

<div {{ $attributes->class(['flex items-center gap-3']) }}>
    <span @class(['flex size-11 shrink-0 items-center justify-center rounded-xl', 'bg-white/10 text-teal-200 ring-1 ring-white/15' => $inverse, 'bg-slate-900 text-white' => ! $inverse])>
        <x-prototype.icon name="academic" class="size-7" />
    </span>
    <div>
        <p @class(['text-base font-bold tracking-wide', 'text-white' => $inverse, 'text-slate-900' => ! $inverse])>NCKH <span class="font-normal opacity-65">/ Sinh viên</span></p>
        <p @class(['mt-0.5 text-xs', 'text-slate-300' => $inverse, 'text-slate-500' => ! $inverse])>Trường Kỹ thuật và Công nghệ</p>
    </div>
</div>
