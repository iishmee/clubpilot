@props(['tone' => 'neutral', 'icon' => 'circle', 'size' => null])
{{-- A status pill: tinted colour + icon + text, so state never relies on colour alone. --}}
<span {{ $attributes->class(['cp-status', 'cp-status-'.$tone, 'cp-status-lg' => $size === 'lg']) }}><x-icon :name="$icon" :size="$size === 'lg' ? 14 : 12" />{{ $slot }}</span>
