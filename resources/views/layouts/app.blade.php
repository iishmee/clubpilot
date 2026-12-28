<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', 'ClubPilot')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('frontend/theme.css') }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="{{ asset('frontend/ui.js') }}" defer></script>
    @stack('head')
</head>
<body @class(['d-flex flex-column min-vh-100', 'cp-has-sidebar' => auth()->check()])>
    <a class="visually-hidden-focusable" href="#main">Skip to content</a>
    @include('partials.nav')
    <div class="cp-workspace d-flex flex-column flex-grow-1">
        <main id="main" class="container cp-main flex-grow-1" tabindex="-1">
            @include('partials.flash')
            @yield('content')
        </main>
        <footer class="cp-footer">
            <div class="container d-flex flex-wrap justify-content-between gap-2">
                <span>© {{ date('Y') }} ClubPilot</span>
                <span>A simpler way to run your club.</span>
            </div>
        </footer>
    </div>
    @stack('scripts')
</body>
</html>
