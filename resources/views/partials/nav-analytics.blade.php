@if ((auth()->user()->isOrganizer() || auth()->user()->managedClubIds() !== []) || auth()->user()->isAdmin())
    <li class="nav-item">
        <a @class(['nav-link', 'active' => request()->routeIs('analytics.*')]) @if (request()->routeIs('analytics.*')) aria-current="page" @endif href="{{ route('analytics.index') }}">Analytics</a>
    </li>
@endif