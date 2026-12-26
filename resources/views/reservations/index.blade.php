@extends('layouts.app')

@section('title', 'Reservations · ClubPilot')

@section('content')
    <x-page-header eyebrow="Manage" :title="auth()->user()->isAdmin() ? 'Venue requests' : 'My venue requests'">
        Every venue request and where it stands in administrator approval.
    </x-page-header>
    @if ($reservations->isEmpty())
        <x-empty-state icon="building" title="No venue requests">
            @if (auth()->user()->isAdmin())
                When organizers request a venue for an approved event, the request will appear here.
            @else
                Venue requests are made from an approved event proposal. Open one of your approved events and choose “Request Venue”.
            @endif
            @if (auth()->user()->isOrganizer())
                <x-slot:actions>
                    <a class="btn btn-outline-secondary" href="{{ route('events.index') }}">Go to event proposals</a>
                </x-slot:actions>
            @endif
        </x-empty-state>
    @else
        <div class="card cp-table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle cp-table cp-table-stack">
                    <thead><tr><th>Event</th><th>Venue</th><th>Requested time</th><th>Status</th><th>Requester</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($reservations as $reservation)
                            <tr>
                                <td class="cp-cell-primary"><a class="cp-row-title" href="{{ route('events.show', $reservation->event) }}">{{ $reservation->event->title }}</a></td>
                                <td data-label="Venue">{{ $reservation->venue->name }}</td>
                                <td data-label="Requested time" class="small">{{ $reservation->starts_at->format('M j, Y H:i') }} – {{ $reservation->ends_at->format('M j, Y H:i') }}</td>
                                <td data-label="Status"><x-status.reservation :status="$reservation->status" /></td>
                                <td data-label="Requester">{{ $reservation->requester->name }}</td>
                                <td class="cp-cell-actions"><div class="cp-actions"><a class="btn btn-sm btn-outline-secondary" href="{{ route('reservations.show', $reservation) }}">Details</a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <x-pagination :paginator="$reservations" />
    @endif
@endsection
