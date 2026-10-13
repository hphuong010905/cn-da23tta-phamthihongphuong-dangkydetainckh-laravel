@extends('layouts.app')

@section('title', 'Lịch minh họa')

@section('content')
    <div class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-teal-700">Không gian nghiên cứu</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-slate-900">Lịch minh họa</h1>
        <p class="mt-2 text-sm leading-6 text-slate-500">Xem cách trình bày ngày, giờ và địa điểm trên một trang riêng.</p>
    </div>

    <x-prototype.notice />

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white" aria-labelledby="schedule-title">
        <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
            <h2 id="schedule-title" class="text-base font-semibold text-slate-900">Các lịch mẫu</h2>
            <p class="mt-1 text-xs leading-5 text-slate-500">Ngày, giờ và phòng trong danh sách đều là giả định.</p>
        </div>
        <ul class="divide-y divide-slate-100 px-5 sm:px-6">
            @foreach ($sampleEvents as $event)
                <li class="flex items-start gap-4 py-5">
                    <div class="w-16 shrink-0 rounded-xl border border-slate-200 bg-slate-50 py-2 text-center" aria-hidden="true">
                        <p class="text-2xl font-semibold text-slate-800">{{ $event['day'] }}</p>
                        <p class="mt-0.5 text-[9px] font-semibold tracking-wider text-slate-500">{{ $event['month'] }}</p>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm leading-6 font-semibold text-slate-800">{{ $event['title'] }}</h3>
                        <p class="mt-1.5 flex items-start gap-2 text-xs leading-5 text-slate-500"><x-prototype.icon name="clock" class="mt-0.5 size-3.5" /><span>{{ $event['date'] }} · {{ $event['time'] }}</span></p>
                        <p class="mt-1 flex items-start gap-2 text-xs leading-5 text-slate-500"><x-prototype.icon name="pin" class="mt-0.5 size-3.5" /><span>{{ $event['place'] }}</span></p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
