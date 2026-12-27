@extends('layouts.app')

@section('title', 'Analytics · ClubPilot')

@section('content')
    @php
        $totals = $analytics['totals'];
        $pipeline = $analytics['pipeline'];
        $rate = fn (?float $value): string => $value === null ? '—' : $value.'%';
    @endphp

    <x-page-header eyebrow="Reports" title="Analytics">
        {{ $analytics['scope'] === 'all' ? 'Performance across every club and event.' : 'Performance of the events you organize.' }}
    </x-page-header>

    @if ($pipeline['total'] === 0)
        <x-empty-state icon="grid" title="Nothing to report yet">
            Analytics appear once event proposals have been created.
        </x-empty-state>
    @else
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-4">
                <div class="card cp-stat">
                    <p class="cp-stat-label">Approved events</p>
                    <p class="cp-stat-value">{{ $totals['events'] }}</p>
                    <p class="cp-meta mb-0">{{ $totals['upcoming'] }} upcoming · {{ $totals['held'] }} held</p>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="card cp-stat">
                    <p class="cp-stat-label">Confirmed registrations</p>
                    <p class="cp-stat-value">{{ $totals['confirmed'] }}</p>
                    <p class="cp-meta mb-0">{{ $totals['cancelled'] }} cancelled</p>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="card cp-stat">
                    <p class="cp-stat-label">On waitlists</p>
                    <p class="cp-stat-value">{{ $totals['waitlisted'] }}</p>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="card cp-stat">
                    <p class="cp-stat-label">Checked in</p>
                    <p class="cp-stat-value">{{ $totals['attended'] }}</p>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="card cp-stat">
                    <p class="cp-stat-label">Attendance rate</p>
                    <p class="cp-stat-value">{{ $rate($totals['attendance_rate']) }}</p>
                    @if ($totals['attendance_rate'] !== null)
                        <div class="cp-progress" role="presentation"><span style="width: {{ min(100, $totals['attendance_rate']) }}%"></span></div>
                    @endif
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="card cp-stat">
                    <p class="cp-stat-label">Volunteers placed</p>
                    <p class="cp-stat-value">{{ $totals['volunteers_placed'] }} / {{ $totals['volunteer_slots'] }}</p>
                    <p class="cp-meta mb-0">accepted vs. slots needed</p>
                </div>
            </div>
        </div>

        <section class="cp-section" aria-labelledby="pipeline-heading">
            <h2 class="cp-section-title" id="pipeline-heading">Proposal pipeline <span class="cp-count">{{ $pipeline['total'] }}</span></h2>
            <div class="card card-body">
                @foreach ($pipeline['stages'] as $stage)
                    <div class="d-flex justify-content-between small mb-1"><span>{{ $stage['label'] }}</span><strong>{{ $stage['count'] }}</strong></div>
                    <div @class(['cp-progress', 'mb-3' => ! $loop->last]) role="presentation"><span style="width: {{ $stage['percent'] }}%"></span></div>
                @endforeach
            </div>
        </section>

        <section class="cp-section" aria-labelledby="clubs-heading">
            <h2 class="cp-section-title" id="clubs-heading">Club performance <span class="cp-count">{{ $analytics['clubs']->count() }}</span></h2>
            @if ($analytics['clubs']->isEmpty())
                <x-empty-state icon="users" title="No approved events yet" size="sm">
                    Club figures appear once an event has been approved.
                </x-empty-state>
            @else
                <div class="card cp-table-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cp-table cp-table-stack">
                            <thead><tr><th>Club</th><th>Events</th><th>Confirmed registrations</th><th>Checked in</th><th>Attendance rate</th></tr></thead>
                            <tbody>
                                @foreach ($analytics['clubs'] as $club)
                                    <tr>
                                        <td class="cp-cell-primary"><span class="cp-row-title">{{ $club['club'] }}</span></td>
                                        <td data-label="Events">{{ $club['events'] }}</td>
                                        <td data-label="Confirmed registrations">{{ $club['confirmed'] }}</td>
                                        <td data-label="Checked in">{{ $club['attended'] }}</td>
                                        <td data-label="Attendance rate">{{ $rate($club['attendance_rate']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        <section class="cp-section" aria-labelledby="events-heading">
            <h2 class="cp-section-title" id="events-heading">Event performance <span class="cp-count">{{ $analytics['events']->count() }}</span></h2>
            @if ($analytics['events']->isEmpty())
                <x-empty-state icon="calendar" title="No approved events yet" size="sm">
                    Event figures appear once an event has been approved.
                </x-empty-state>
            @else
                <div class="card cp-table-card">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cp-table cp-table-stack">
                            <thead><tr><th>Event</th><th>Date</th><th>Registered</th><th>Waitlisted</th><th>Checked in</th><th>Attendance rate</th></tr></thead>
                            <tbody>
                                @foreach ($analytics['events'] as $row)
                                    <tr>
                                        <td class="cp-cell-primary">
                                            <a class="cp-row-title" href="{{ route('events.show', $row['id']) }}">{{ $row['title'] }}</a>
                                            <span class="d-block cp-meta">{{ $row['club'] }}</span>
                                        </td>
                                        <td data-label="Date" class="small">{{ $row['starts_at']?->format('M j, Y') ?? 'Not scheduled' }}</td>
                                        <td data-label="Registered">{{ $row['confirmed'] }}{{ $row['capacity'] ? ' / '.$row['capacity'] : '' }}</td>
                                        <td data-label="Waitlisted">{{ $row['waitlisted'] }}</td>
                                        <td data-label="Checked in">{{ $row['attended'] }}</td>
                                        <td data-label="Attendance rate">{{ $rate($row['attendance_rate']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="cp-meta mt-2">Showing the 15 most recent approved events.</p>
            @endif
        </section>
    @endif
<section class="card card-body my-3"><h2 class="h5">Membership, service and finance</h2>
<dl class="row">@foreach ($analytics['extended'] as $metric => $value)<dt class="col-sm-6">{{ str($metric)->replace('_', ' ')->title() }}</dt><dd class="col-sm-6">{{ $value }}</dd>@endforeach</dl>
<a href="{{ route('analytics.export', request()->query()) }}">Export this report as CSV</a>
<form method="GET" class="row g-2 mt-3">
@foreach (['club_id' => 'Club ID', 'event_id' => 'Event ID', 'from' => 'From date', 'to' => 'To date'] as $field => $label)
<div class="col-sm-3"><label class="form-label" for="filter-{{ $field }}">{{ $label }}</label><input class="form-control" id="filter-{{ $field }}" name="{{ $field }}" type="{{ in_array($field, ['from', 'to']) ? 'date' : 'number' }}" value="{{ request($field) }}"></div>
@endforeach
<div class="col-12"><button class="btn btn-primary">Filter report</button></div></form></section>
@endsection