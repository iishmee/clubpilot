@props(['status', 'size' => null])
{{-- Volunteer opportunity (open / closed) and application (pending / accepted / rejected) status. --}}
@php
    [$tone, $icon] = match ($status) {
        'open' => ['success', 'check-circle'],
        'closed' => ['neutral', 'lock'],
        'pending' => ['warning', 'clock'],
        'accepted' => ['success', 'check'],
        'rejected' => ['danger', 'x'],
        default => ['neutral', 'circle'],
    };
@endphp
<x-status :tone="$tone" :icon="$icon" :size="$size" {{ $attributes }}>{{ $slot->isEmpty() ? str($status)->title() : $slot }}</x-status>
