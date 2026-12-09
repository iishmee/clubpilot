@props(['status', 'size' => null])
{{-- Venue reservation status: pending → approved / rejected. Pass a slot to override the label. --}}
@php
    [$tone, $icon, $label] = match ($status) {
        \App\Models\Reservation::STATUS_PENDING => ['warning', 'clock', 'Pending Administrator Approval'],
        \App\Models\Reservation::STATUS_APPROVED => ['success', 'check', 'Approved · Confirmed'],
        default => ['danger', 'x', 'Rejected'],
    };
@endphp
<x-status :tone="$tone" :icon="$icon" :size="$size" {{ $attributes }}>{{ $slot->isEmpty() ? $label : $slot }}</x-status>
