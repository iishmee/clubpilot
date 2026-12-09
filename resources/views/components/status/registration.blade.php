@props(['registration', 'size' => null])
{{-- Registration status: confirmed / waitlisted / cancelled. Pass a slot to override the label. --}}
@php
    [$tone, $icon, $label] = match (true) {
        $registration->isConfirmed() => ['success', 'check', 'Confirmed'],
        $registration->isWaitlisted() => ['warning', 'hourglass', 'Waitlisted'],
        default => ['neutral', 'ban', 'Cancelled'],
    };
@endphp
<x-status :tone="$tone" :icon="$icon" :size="$size" {{ $attributes }}>{{ $slot->isEmpty() ? $label : $slot }}</x-status>
