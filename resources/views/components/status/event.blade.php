@props(['status', 'size' => null])
{{-- Event proposal status: draft → pending review → approved / revision requested / rejected. --}}
@php
    [$tone, $icon] = match ($status) {
        \App\Models\Event::STATUS_DRAFT => ['neutral', 'pencil'],
        \App\Models\Event::STATUS_PENDING_REVIEW => ['info', 'clock'],
        \App\Models\Event::STATUS_REVISION_REQUESTED => ['warning', 'rotate-ccw'],
        \App\Models\Event::STATUS_APPROVED => ['success', 'check'],
        \App\Models\Event::STATUS_REJECTED => ['danger', 'x'],
        default => ['neutral', 'circle'],
    };
@endphp
<x-status :tone="$tone" :icon="$icon" :size="$size" {{ $attributes }}>{{ $slot->isEmpty() ? str($status)->replace('_', ' ')->title() : $slot }}</x-status>
