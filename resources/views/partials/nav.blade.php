{{--
    The one navigation header for every authenticated page (dashboard included).
    Role checks are unchanged from the original nav: organizers and admins see
    the management links, only admins see the review queues.
--}}
<nav class="navbar navbar-expand-lg cp-navbar sticky-top" aria-label="Main">
    <div class="container">
        <a class="navbar-brand cp-brand" href="/">
            <span class="cp-brand-mark" aria-hidden="true">C</span>
            <span>ClubPilot</span>
        </a>
        @auth
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#cp-nav" aria-controls="cp-nav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="cp-nav">
                <ul class="navbar-nav me-auto ms-lg-3 gap-lg-1">
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('dashboard')]) @if (request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}">Dashboard</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Clubs</a>
                        <ul class="dropdown-menu">
                            @foreach (['clubs.directory' => 'Club directory', 'club-proposals.index' => 'Club proposals', 'memberships.index' => 'Memberships', 'elections.index' => 'Elections', 'dues.index' => 'Membership dues', 'equipment.index' => 'Equipment', 'loans.index' => 'Equipment loans'] as $link => $label)
                                <li><a class="dropdown-item" href="{{ route($link) }}">{{ $label }}</a></li>
                            @endforeach
                            @if (auth()->user()->isAdmin())<li><a class="dropdown-item" href="{{ route('club-positions.index') }}">Club positions</a></li>@endif
                        </ul>
                    </li>
                    @include('partials.nav-analytics')
                    @include('partials.nav-finance-feedback')
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('registrations.browse')]) @if (request()->routeIs('registrations.browse')) aria-current="page" @endif href="{{ route('registrations.browse') }}">Open events</a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('registrations.index')]) @if (request()->routeIs('registrations.index')) aria-current="page" @endif href="{{ route('registrations.index') }}">My registrations</a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('volunteers.*')]) @if (request()->routeIs('volunteers.*')) aria-current="page" @endif href="{{ route('volunteers.index') }}">Volunteering</a>
                    </li>
                    @if (auth()->user()->isMember())
                        <li class="nav-item"><a class="nav-link" href="{{ route('tasks.mine') }}">My tasks</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('shifts.mine') }}">My shifts</a></li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('service-hours.index') }}">Service hours</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('certificates.index') }}">Certificates</a>
                    </li>
                    @if (auth()->user()->isOrganizer() || auth()->user()->isAdmin())
                        @php($manageActive = request()->routeIs('events.index', 'events.create', 'events.show', 'events.edit', 'venues.*', 'reservations.index', 'reservations.show', 'events.reservations.*'))
                        <li class="nav-item dropdown">
                            <a @class(['nav-link dropdown-toggle', 'active' => $manageActive]) href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Manage</a>
                            <ul class="dropdown-menu">
                                <li><a @class(['dropdown-item', 'active' => request()->routeIs('events.index', 'events.create', 'events.show', 'events.edit')]) href="{{ route('events.index') }}">Event proposals</a></li>
                                <li><a @class(['dropdown-item', 'active' => request()->routeIs('venues.*')]) href="{{ route('venues.index') }}">Venues</a></li>
                                <li><a @class(['dropdown-item', 'active' => request()->routeIs('reservations.index', 'reservations.show')]) href="{{ route('reservations.index') }}">Reservations</a></li>
                            </ul>
                        </li>
                    @endif
                    @if (auth()->user()->isAdmin())
                        @php($reviewActive = request()->routeIs('events.reviews.*', 'reservations.reviews.*'))
                        <li class="nav-item dropdown">
                            <a @class(['nav-link dropdown-toggle', 'active' => $reviewActive]) href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Review</a>
                            <ul class="dropdown-menu">
                                <li><a @class(['dropdown-item', 'active' => request()->routeIs('events.reviews.*')]) href="{{ route('events.reviews.index') }}">Proposal review</a></li>
                                <li><a @class(['dropdown-item', 'active' => request()->routeIs('reservations.reviews.*')]) href="{{ route('reservations.reviews.index') }}">Reservation review</a></li>
                            </ul>
                        </li>
                    @endif
                </ul>
                <ul class="navbar-nav cp-user-menu">
                    @include('partials.nav-announcements')
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="cp-avatar" aria-hidden="true">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                            <span>{{ auth()->user()->name }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg-end">
                            <li><h6 class="dropdown-header">Signed in as {{ str(auth()->user()->role ?: 'member')->title() }}</h6></li>
                            @include('partials.nav-expenses') 
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button class="dropdown-item d-flex align-items-center gap-2" type="submit"><x-icon name="log-out" size="15" />Sign out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        @endauth
    </div>
</nav>
