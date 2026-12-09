@props(['icon' => 'inbox', 'title', 'size' => null])
{{-- Friendly empty state: icon, headline, explanation, optional actions. --}}
<div {{ $attributes->class(['cp-empty', 'cp-empty-sm' => $size === 'sm']) }}>
    <span class="cp-empty-icon"><x-icon :name="$icon" :size="$size === 'sm' ? 20 : 24" /></span>
    <p class="cp-empty-title">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <p class="cp-empty-text">{{ $slot }}</p>
    @endif
    @isset($actions)
        <div class="cp-empty-actions">{{ $actions }}</div>
    @endisset
</div>
