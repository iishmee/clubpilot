@props(['title', 'eyebrow' => null])
{{-- Standard page heading: one h1 size on every page, optional eyebrow, subtitle slot and actions. --}}
<header {{ $attributes->class('cp-page-header') }}>
    <div>
        @if ($eyebrow)
            <p class="cp-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="cp-page-title">{{ $title }}</h1>
        @if ($slot->isNotEmpty())
            <div class="cp-page-subtitle">{{ $slot }}</div>
        @endif
    </div>
    @isset($actions)
        <div class="cp-page-actions">{{ $actions }}</div>
    @endisset
</header>
