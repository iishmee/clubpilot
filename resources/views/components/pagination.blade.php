@props(['paginator'])
{{-- Bootstrap-styled pagination (the framework default renders Tailwind markup, which this app does not load). --}}
@if ($paginator->hasPages())
    <div class="cp-pagination">{{ $paginator->links('pagination::bootstrap-5') }}</div>
@endif
