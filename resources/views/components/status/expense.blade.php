@props(['status', 'size' => null])
{{-- Expense claim status: pending / approved / rejected / reimbursed. --}}
@php
    [$tone, $icon] = match ($status) {
        'pending' => ['warning', 'clock'],
        'approved' => ['info', 'check'],
        'rejected' => ['danger', 'x'],
        'reimbursed' => ['success', 'check-circle'],
        default => ['neutral', 'circle'],
    };
@endphp
<x-status :tone="$tone" :icon="$icon" :size="$size" {{ $attributes }}>{{ $slot->isEmpty() ? str($status)->title() : $slot }}</x-status>