@extends('layouts.app')

@section('title', 'Dashboard · ClubPilot')

@push('scripts')
    <script src="{{ asset('frontend/dashboard.js') }}" defer></script>
@endpush

@section('content')
    <section class="cp-hero mb-4">
        <p class="cp-eyebrow">Your club, in sync</p>
        <h1>Welcome, {{ auth()->user()->name }}.</h1>
        <p>Everything you need to run and enjoy club events, in one place.</p>
        <span class="cp-role-chip"><x-icon name="user" size="13" />{{ str(auth()->user()->role ?: 'member')->title() }}</span>
    </section>

    <section class="cp-section" aria-labelledby="attend-heading">
        <h2 class="cp-section-title" id="attend-heading">Attend &amp; help out</h2>
        <div class="row g-3">
            <div class="col-md-6 col-xl-4">
                <a class="card cp-list-card cp-quick-link" href="{{ route('registrations.browse') }}">
                    <span class="cp-quick-icon"><x-icon name="calendar" size="20" /></span>
                    <span><span class="d-block cp-quick-title">Open events</span><span class="d-block cp-quick-text">Find approved events and save a seat.</span></span>
                </a>
            </div>
            <div class="col-md-6 col-xl-4">
                <a class="card cp-list-card cp-quick-link" href="{{ route('registrations.index') }}">
                    <span class="cp-quick-icon"><x-icon name="ticket" size="20" /></span>
                    <span><span class="d-block cp-quick-title">My registrations</span><span class="d-block cp-quick-text">Your tickets, waitlist places and check-in codes.</span></span>
                </a>
            </div>
            <div class="col-md-6 col-xl-4">
                <a class="card cp-list-card cp-quick-link" href="{{ route('volunteers.index') }}">
                    <span class="cp-quick-icon"><x-icon name="heart" size="20" /></span>
                    <span><span class="d-block cp-quick-title">Volunteering</span><span class="d-block cp-quick-text">Lend a hand at upcoming club events.</span></span>
                </a>
            </div>
        </div>
    </section>

    @if (auth()->user()->isOrganizer() || auth()->user()->isAdmin())
        <section class="cp-section" aria-labelledby="manage-heading">
            <h2 class="cp-section-title" id="manage-heading">Manage</h2>
            <div class="row g-3">
                <div class="col-md-6 col-xl-4">
                    <a class="card cp-list-card cp-quick-link" href="{{ route('events.index') }}">
                        <span class="cp-quick-icon"><x-icon name="file-text" size="20" /></span>
                        <span><span class="d-block cp-quick-title">Event proposals</span><span class="d-block cp-quick-text">Draft, submit and track proposals.</span></span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-4">
                    <a class="card cp-list-card cp-quick-link" href="{{ route('venues.index') }}">
                        <span class="cp-quick-icon"><x-icon name="building" size="20" /></span>
                        <span><span class="d-block cp-quick-title">Venues</span><span class="d-block cp-quick-text">Rooms and halls available to book.</span></span>
                    </a>
                </div>
                <div class="col-md-6 col-xl-4">
                    <a class="card cp-list-card cp-quick-link" href="{{ route('reservations.index') }}">
                        <span class="cp-quick-icon"><x-icon name="map-pin" size="20" /></span>
                        <span><span class="d-block cp-quick-title">Reservations</span><span class="d-block cp-quick-text">Venue requests and their approval status.</span></span>
                    </a>
                </div>
                @if (auth()->user()->isAdmin())
                    <div class="col-md-6 col-xl-4">
                        <a class="card cp-list-card cp-quick-link" href="{{ route('events.reviews.index') }}">
                            <span class="cp-quick-icon"><x-icon name="clipboard-check" size="20" /></span>
                            <span><span class="d-block cp-quick-title">Proposal review</span><span class="d-block cp-quick-text">Proposals waiting for your decision.</span></span>
                        </a>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <a class="card cp-list-card cp-quick-link" href="{{ route('reservations.reviews.index') }}">
                            <span class="cp-quick-icon"><x-icon name="shield-check" size="20" /></span>
                            <span><span class="d-block cp-quick-title">Reservation review</span><span class="d-block cp-quick-text">Venue requests to approve or reject.</span></span>
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="cp-section" aria-labelledby="status-heading">
        <h2 class="cp-section-title" id="status-heading">System status</h2>
        <div class="card card-body d-flex flex-row align-items-center gap-3" aria-live="polite">
            <span id="database-indicator" class="database-indicator checking" aria-hidden="true"></span>
            <div>
                <p class="mb-0 fw-semibold" id="database-status">Checking connection…</p>
                <p class="mb-0 small text-body-secondary" id="database-detail">Verifying the backend API and database.</p>
            </div>
        </div>
    </section>
@endsection
