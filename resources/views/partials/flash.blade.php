{{-- Success messages appear as a toast; validation errors as a persistent alert at the top of the page. --}}
@php($successMessage = session('status') ?? session('success'))
@if ($successMessage)
    <div class="cp-toast-region" aria-live="polite">
        <div class="cp-toast" role="status">
            <span class="cp-toast-icon"><x-icon name="check-circle" size="18" /></span>
            <div class="cp-toast-body">{{ $successMessage }}</div>
            <button type="button" class="cp-toast-close" aria-label="Dismiss notification"><x-icon name="x" size="15" /></button>
        </div>
    </div>
@endif
@if ($errors->any())
    <div class="cp-alert cp-alert-danger" role="alert">
        <span class="cp-alert-icon"><x-icon name="alert-circle" size="18" /></span>
        <div>
            <p class="cp-alert-title">{{ $errors->count() === 1 ? 'Something needs your attention' : 'A few things need your attention' }}</p>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    </div>
@endif
