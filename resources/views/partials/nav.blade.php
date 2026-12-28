@auth
    @php
        $user = auth()->user();
        $canManageEvents = $user->isOrganizer() || $user->isAdmin();
        $canViewExpenses = $user->isOrganizer() || $user->isAdmin() || $user->managedClubIds(['representative', 'treasurer', 'expense_reviewer']) !== [];
        $canViewAnalytics = ($user->isOrganizer() || $user->managedClubIds() !== []) || $user->isAdmin();
        $unread = \App\Models\Notification::query()->where('user_id', auth()->id())->whereNull('read_at')->whereHas('announcement', fn ($q) => $q->visibleTo($user))->count();
        $navigationGroups = [
            'clubs' => ['Clubs', 'users', [
                ['clubs.directory', 'Club directory', 'clubs.*', true],
                ['club-proposals.index', 'Club proposals', 'club-proposals.*', true],
                ['memberships.index', 'Memberships', 'memberships.*', true],
                ['elections.index', 'Elections', 'elections.*', true],
                ['dues.index', 'Membership dues', 'dues.*', true],
                ['equipment.index', 'Equipment', 'equipment.*', true],
                ['loans.index', 'Equipment loans', 'loans.*', true],
                ['club-positions.index', 'Club positions', 'club-positions.*', $user->isAdmin()],
            ]],
            'events' => ['Events', 'calendar', [
                ['registrations.browse', 'Open events', 'registrations.browse', true],
                ['registrations.index', 'My registrations', 'registrations.index', true],
                ['events.index', 'Event proposals', ['events.index', 'events.create', 'events.show', 'events.edit', 'agenda.*', 'attendance.*', 'registrations.roster'], $canManageEvents],
                ['venues.index', 'Venues', 'venues.*', $canManageEvents],
                ['reservations.index', 'Reservations', ['reservations.index', 'reservations.show', 'events.reservations.*'], $canManageEvents],
                ['events.reviews.index', 'Proposal review', 'events.reviews.*', $user->isAdmin()],
                ['reservations.reviews.index', 'Reservation review', 'reservations.reviews.*', $user->isAdmin()],
            ]],
            'volunteering' => ['Volunteering', 'heart', [
                ['volunteers.index', 'Volunteer opportunities', 'volunteers.*', true],
                ['tasks.mine', 'My tasks', 'tasks.*', $user->isMember()],
                ['shifts.mine', 'My shifts', 'shifts.*', $user->isMember()],
                ['service-hours.index', 'Service hours', 'service-hours.*', true],
                ['certificates.index', 'Certificates', 'certificates.*', true],
            ]],
            'finance' => ['Finance', 'file-text', [
                ['budgets.index', 'Budgets', 'budgets.*', $canManageEvents],
                ['expenses.index', 'Expense claims', 'expenses.*', $canViewExpenses],
            ]],
            'insights' => ['Insights', 'grid', [
                ['analytics.index', 'Analytics', 'analytics.*', $canViewAnalytics],
                ['improvement-actions.index', 'Improvement actions', 'improvement-actions.*', $canManageEvents],
                ['feedback.index', 'Feedback', 'feedback.*', true],
            ]],
            'communication' => ['Communication', 'message', [
                ['announcements.index', 'Announcements', 'announcements.*', true],
                ['notifications.index', 'Notifications', 'notifications.*', true],
            ]],
        ];
    @endphp
    <button class="cp-navigation-toggle" type="button" aria-controls="cp-sidebar" aria-expanded="false" aria-label="Toggle navigation">
        <x-icon name="list" size="22" />
    </button>
    <aside class="offcanvas-lg offcanvas-start cp-sidebar" tabindex="-1" id="cp-sidebar" aria-labelledby="cp-sidebar-title">
        <div class="cp-sidebar-brand">
            <a class="cp-brand text-decoration-none" href="{{ route('dashboard') }}" aria-label="ClubPilot dashboard">
                <span class="cp-brand-mark" aria-hidden="true">C</span>
                <span class="cp-sidebar-label" id="cp-sidebar-title">ClubPilot</span>
            </a>
            <button class="btn-close d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#cp-sidebar" aria-label="Close navigation"></button>
        </div>
        <nav class="cp-sidebar-nav" aria-label="Main">
            <a @class(['cp-sidebar-link', 'active' => request()->routeIs('dashboard')]) href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif title="Dashboard">
                <x-icon name="grid" size="19" /><span class="cp-sidebar-label">Dashboard</span>
            </a>
            @foreach ($navigationGroups as $groupId => [$groupLabel, $groupIcon, $groupLinks])
                @php
                    $visibleLinks = array_filter($groupLinks, fn ($link) => $link[3]);
                    $groupActive = collect($groupLinks)->contains(fn ($link) => request()->routeIs(...(array) $link[2]));
                @endphp
                @if ($visibleLinks !== [])
                    <details class="cp-nav-group {{ $groupActive ? 'active' : '' }}" @if ($groupActive) open @endif>
                        <summary class="cp-sidebar-link" title="{{ $groupLabel }}" aria-controls="cp-group-{{ $groupId }}">
                            <x-icon :name="$groupIcon" size="19" />
                            <span class="cp-sidebar-label">{{ $groupLabel }}</span>
                            @if ($groupId === 'communication' && $unread > 0)<span class="badge text-bg-danger cp-sidebar-label">{{ $unread }}</span>@endif
                            <span class="cp-nav-chevron" aria-hidden="true"></span>
                        </summary>
                        <ul class="cp-sidebar-children" id="cp-group-{{ $groupId }}">
                            @foreach ($visibleLinks as [$linkRoute, $linkLabel, $linkPatterns])
                                @php($linkActive = request()->routeIs(...(array) $linkPatterns))
                                <li>
                                    <a @class(['cp-sidebar-link', 'active' => $linkActive]) href="{{ route($linkRoute) }}" @if ($linkActive) aria-current="page" @endif>
                                        {{ $linkLabel }}
                                        @if ($linkRoute === 'notifications.index' && $unread > 0)<span class="badge text-bg-danger">{{ $unread }}</span>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            @endforeach
        </nav>
        <div class="cp-sidebar-account">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <span class="cp-avatar flex-shrink-0" aria-hidden="true">{{ str($user->name)->substr(0, 1)->upper() }}</span>
                <div class="cp-sidebar-label min-w-0">
                    <div class="fw-semibold text-break">{{ $user->name }}</div>
                    <div class="small text-secondary">{{ str($user->role ?: 'member')->replace('_', ' ')->title() }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="cp-sidebar-link w-100" type="submit" title="Sign out"><x-icon name="log-out" size="18" /><span class="cp-sidebar-label">Sign out</span></button>
            </form>
        </div>
    </aside>
@else
    <div class="container pt-3">
        <a class="cp-brand text-decoration-none" href="{{ route('home') }}"><span class="cp-brand-mark" aria-hidden="true">C</span>ClubPilot</a>
    </div>
@endauth
