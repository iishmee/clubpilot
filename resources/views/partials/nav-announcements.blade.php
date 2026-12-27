@php($unread = \App\Models\Notification::query()->where('user_id', auth()->id())->whereNull('read_at')->whereHas('announcement', fn ($q) => $q->visibleTo(auth()->user()))->count())
<li class="nav-item">
    <a @class(['nav-link', 'active' => request()->routeIs('announcements.*')]) @if (request()->routeIs('announcements.*')) aria-current="page" @endif href="{{ route('announcements.index') }}">Announcements</a>
</li>
<li class="nav-item">
    <a @class(['nav-link', 'active' => request()->routeIs('notifications.*')]) @if (request()->routeIs('notifications.*')) aria-current="page" @endif href="{{ route('notifications.index') }}">Notifications @if ($unread > 0)<span class="badge text-bg-danger">{{ $unread }}</span>@endif</a>
</li>