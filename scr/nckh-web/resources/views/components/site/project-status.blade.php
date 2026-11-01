@props(['status'])

@php
    $colors = match ($status) {
        \App\Enums\ProjectStatus::Submitted => 'bg-blue-50 text-blue-800',
        \App\Enums\ProjectStatus::Received => 'bg-green-50 text-green-800',
        \App\Enums\ProjectStatus::SupplementationRequested => 'bg-amber-50 text-amber-800',
    };
@endphp

<span {{ $attributes->class(['rounded-full px-3 py-1 text-xs font-semibold', $colors]) }}>{{ $status->label() }}</span>
