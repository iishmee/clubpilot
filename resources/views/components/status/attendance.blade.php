@props(['attendance' => null, 'absent' => 'Not yet'])
{{-- Attendance status for a confirmed registration: checked in, or not (yet). --}}
@if ($attendance)
    <x-status tone="success" icon="check-circle" {{ $attributes }}>Checked in</x-status>
@else
    <x-status tone="neutral" icon="circle" {{ $attributes }}>{{ $absent }}</x-status>
@endif
