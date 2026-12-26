@if (auth()->user()->isOrganizer() || auth()->user()->isAdmin())
    <li class="nav-item">
        <a @class(['nav-link', 'active' => request()->routeIs('budgets.*')]) @if (request()->routeIs('budgets.*')) aria-current="page" @endif href="{{ route('budgets.index') }}">Budgets</a>
    </li>
    <li class="nav-item">
        <a @class(['nav-link', 'active' => request()->routeIs('improvement-actions.*')]) @if (request()->routeIs('improvement-actions.*')) aria-current="page" @endif href="{{ route('improvement-actions.index') }}">Improvement actions</a>
    </li>
@endif
<li class="nav-item">
    <a @class(['nav-link', 'active' => request()->routeIs('feedback.*')]) @if (request()->routeIs('feedback.*')) aria-current="page" @endif href="{{ route('feedback.index') }}">Feedback</a>
</li>