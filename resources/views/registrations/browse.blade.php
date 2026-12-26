@extends('layouts.app')

@section('title', 'Open events · ClubPilot')

@section('content')
    <x-page-header eyebrow="Attend" title="Open events">
        Approved events you can register for. Full events put you on the waitlist automatically.
    </x-page-header>

    @if ($events->isEmpty())
        <x-empty-state icon="calendar" title="Nothing open right now">
            No events are open for registration right now. Approved events show up here as soon as they are announced.
            <x-slot:actions>
                <a class="btn btn-outline-secondary" href="{{ route('registrations.index') }}">View my registrations</a>
            </x-slot:actions>
        </x-empty-state>
    @else
        <div class="row g-3">
            @foreach ($events as $event)
                @php($registration = $mine->get($event->id))
                @php($seatLimit = $event->seatLimit())
                @php($confirmedCount = $registrations->confirmedCount($event))
                <div class="col-md-6 col-xl-4">
                    <article class="card cp-list-card h-100">
                        <div class="card-body d-flex flex-column">
                            <p class="cp-eyebrow mb-1">{{ $event->club_name }}</p>
                            <h2 class="cp-card-title mb-2">{{ $event->title }}</h2>
                            <ul class="cp-meta flex-column mb-3">
                                <li><x-icon name="calendar" size="14" />{{ $event->starts_at?->format('M j, Y H:i') ?? 'Not scheduled' }} – {{ $event->ends_at?->format('M j, Y H:i') ?? 'Not scheduled' }}</li>
                                <li><x-icon name="user" size="14" />Organized by {{ $event->organizer?->name ?? 'Unassigned' }}</li>
                            </ul>

                            <div class="mt-auto">
                                @if ($seatLimit === null)
                                    <x-status tone="neutral" icon="users">Unlimited seats</x-status>
                                @elseif ($confirmedCount >= $seatLimit)
                                    <x-status tone="warning" icon="hourglass">Full · waitlist open</x-status>
                                @else
                                    <x-status tone="success" icon="ticket">{{ $seatLimit - $confirmedCount }} of {{ $seatLimit }} seats left</x-status>
                                @endif
                                @if ($seatLimit !== null && $seatLimit > 0)
                                    <div class="cp-progress" role="presentation"><span style="width: {{ min(100, round($confirmedCount / $seatLimit * 100)) }}%"></span></div>
                                @endif
                            </div>
                        </div>
                        <div class="card-footer bg-transparent d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                            @if ($registration && ! $registration->isCancelled())
                                @if ($registration->isConfirmed())
                                    <x-status tone="success" icon="check">You are registered</x-status>
                                @else
                                    <x-status tone="warning" icon="hourglass">You are on the waitlist</x-status>
                                @endif
                            @else
                                <form method="POST" action="{{ route('registrations.store', $event) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">
                                        {{ $seatLimit !== null && $confirmedCount >= $seatLimit ? 'Join waitlist' : 'Register' }}
                                    </button>
                                </form>
                            @endif
                            <div class="d-flex gap-2">
                                @if ($registration && ! $registration->isCancelled())
                                    <a class="btn btn-sm btn-link" href="{{ route('registrations.index') }}">Manage</a>
                                @endif
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('agenda.index', $event) }}">View agenda</a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <x-pagination :paginator="$events" />
    @endif
@endsection
