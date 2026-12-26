@extends('layouts.app')

@section('title', 'Election Results · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="mb-1">Election Results</h2>
            <h5>{{ $election->title }}</h5>

            <p class="text-muted mb-0">
                {{ $election->club?->name }}
            </p>
        </div>

        <a href="{{ route('elections.show', $election) }}"
           class="btn btn-outline-secondary">
            Back to Election
        </a>

    </div>

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    @php

        $totalCandidates = collect($results)->sum(
            fn ($result) => $result['candidates']->count()
        );

        $totalSeats = collect($results)->sum(
            fn ($result) => $result['position']->seats
        );

        $totalWinners = collect($results)->sum(
            fn ($result) => $result['winners']->count()
        );

        $totalVotes = collect($results)->sum(
            fn ($result) => $result['candidates']->sum(
                fn ($candidate) => $election->results_published
                    ? $candidate->total_votes
                    : $candidate->ballots_count
            )
        );

    @endphp

    @if($election->results_published)

        <div class="alert alert-success">

            <h5>Official Election Results</h5>

            <p>
                Election results have been published and club
                leadership positions have been updated.
            </p>

            <p class="mb-1">
                <strong>Published By:</strong>
                {{ $election->publisher?->name ?? 'Unavailable' }}
            </p>

            <p class="mb-0">
                <strong>Published At:</strong>
                {{ $election->published_at?->format('d M Y, h:i A') }}
            </p>

        </div>

    @else

        <div class="alert alert-warning">

            <h5>Preliminary Election Results</h5>

            <p class="mb-0">
                These results are currently visible only to the
                university administrator.
            </p>

        </div>

    @endif

    <div class="row g-3 mb-4">

        <div class="col-6 col-md-3">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Total Candidates</h6>

                    <h2 class="text-primary">
                        {{ $totalCandidates }}
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Original Round Votes</h6>

                    <h2 class="text-primary">
                        {{ $totalVotes }}
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>
                        {{ $election->results_published ? 'Elected Officers' : 'Confirmed Winners' }}
                    </h6>

                    <h2 class="text-success">
                        {{ $totalWinners }}
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-3">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Election Seats</h6>

                    <h2 class="text-primary">
                        {{ $totalSeats }}
                    </h2>

                </div>

            </div>

        </div>

    </div>

    @if($hasTie)

        <div class="alert alert-danger">

            <h5>Unresolved Election Ties</h5>

            <p class="mb-0">
                One or more positions require a runoff election.
                Final results cannot be published until all ties are resolved.
            </p>

        </div>

    @endif

    @foreach($results as $result)

        @php

            $position = $result['position'];

            $candidates = $result['candidates'];

            $winners = $result['winners'];

            $tiedCandidates = $result['tied_candidates'] ?? collect();

            $runoffPending = $result['runoff_pending'] ?? false;

            $latestRunoff = $result['latest_runoff'] ?? null;

            $runoffs = $result['runoffs'] ?? collect();

            $positionVotes = $candidates->sum(
                fn ($candidate) => $election->results_published
                    ? $candidate->total_votes
                    : $candidate->ballots_count
            );

        @endphp

        <div class="card shadow-sm mb-4">

            <div class="card-header d-flex justify-content-between align-items-center">

                <h5 class="mb-0">
                    {{ $position->name }}
                </h5>

                <span class="badge bg-primary">

                    {{ $position->seats }}
                    {{ $position->seats === 1 ? 'Seat' : 'Seats' }}

                </span>

            </div>

            <div class="card-body">

                <div class="row g-3 mb-3">

                    <div class="col-md-4">

                        <strong>Total Candidates:</strong>
                        {{ $candidates->count() }}

                    </div>

                    <div class="col-md-4">

                        <strong>Original Round Votes:</strong>
                        {{ $positionVotes }}

                    </div>

                    <div class="col-md-4">

                        <strong>Confirmed Winners:</strong>
                        {{ $winners->count() }}

                    </div>

                </div>

                @if($candidates->isEmpty())

                    <div class="alert alert-light border">
                        No candidates registered for this position.
                    </div>

                @else

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle">

                            <thead class="table-light">

                                <tr>
                                    <th>SL</th>
                                    <th>Candidate Name</th>
                                    <th>Previous Position</th>
                                    <th>Original Votes</th>
                                    <th>Vote Percentage</th>
                                    <th>Result</th>
                                </tr>

                            </thead>

                            <tbody>

                                @foreach($candidates as $candidate)

                                    @php

                                        $votes = $election->results_published
                                            ? $candidate->total_votes
                                            : $candidate->ballots_count;

                                        $percentage = $positionVotes > 0
                                            ? round(($votes / $positionVotes) * 100, 2)
                                            : 0;

                                        $isWinner = $winners->contains(
                                            'id',
                                            $candidate->id
                                        );

                                        $isTied = $tiedCandidates->contains(
                                            'id',
                                            $candidate->id
                                        );

                                    @endphp

                                    <tr class="{{ $isWinner ? 'table-success' : ($isTied ? 'table-warning' : '') }}">

                                        <td>{{ $loop->iteration }}</td>

                                        <td class="fw-semibold">
                                            {{ $candidate->user?->name ?? 'Unavailable' }}
                                        </td>

                                        <td>
                                            {{ $candidate->current_position }}
                                        </td>

                                        <td class="fw-semibold">
                                            {{ $votes }}
                                        </td>

                                        <td>

                                            <div class="progress mb-1"
                                                 style="height: 15px;">

                                                <div class="progress-bar {{ $isWinner ? 'bg-success' : 'bg-primary' }}"
                                                     style="width: {{ $percentage }}%">
                                                </div>

                                            </div>

                                            <small>
                                                {{ $percentage }}%
                                            </small>

                                        </td>

                                        <td>

                                            @if($isWinner)

                                                <span class="badge bg-success">

                                                    {{ $election->results_published
                                                        ? 'Elected'
                                                        : 'Confirmed Winner' }}

                                                </span>

                                            @elseif($isTied)

                                                <span class="badge bg-warning text-dark">
                                                    Runoff Required
                                                </span>

                                            @else

                                                <span class="badge bg-secondary">
                                                    Not Elected
                                                </span>

                                            @endif

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                @endif

                @if($winners->isNotEmpty())

                    <div class="alert alert-success">

                        <strong>

                            {{ $election->results_published
                                ? 'Elected Officers'
                                : 'Confirmed Winners' }}

                        </strong>

                        <ul class="mt-2 mb-0">

                            @foreach($winners as $winner)

                                <li>

                                    {{ $winner->user?->name ?? 'Unavailable' }}

                                    — {{ $position->name }}

                                </li>

                            @endforeach

                        </ul>

                    </div>

                @endif

                @if($result['has_tie'])

                    <div class="alert alert-warning">

                        <h6>Tied Candidates</h6>

                        <ul class="mb-2">

                            @foreach($tiedCandidates as $candidate)

                                <li>
                                    {{ $candidate->user?->name ?? 'Unavailable' }}
                                </li>

                            @endforeach

                        </ul>

                        <strong>Seats requiring runoff:</strong>

                        {{ $result['runoff_seats'] ?? 0 }}

                    </div>

                    @if($runoffPending && $latestRunoff)

                        <div class="alert alert-info">

                            <h6>
                                Runoff Round {{ $latestRunoff->round }}
                            </h6>

                            <p class="mb-1">

                                <strong>Voting Start:</strong>

                                {{ $latestRunoff->starts_at->format('d M Y, h:i A') }}

                            </p>

                            <p>

                                <strong>Voting End:</strong>

                                {{ $latestRunoff->ends_at->format('d M Y, h:i A') }}

                            </p>

                            <a href="{{ route('elections.runoffs.show', $latestRunoff) }}"
                               class="btn btn-primary">
                                View Runoff Election
                            </a>

                        </div>

                    @elseif($user->isUniversityAdmin() && $election->canPublishResults())

                        <div class="border rounded p-3 mb-3">

                            <h5 class="mb-3">
                                Schedule Runoff Election
                            </h5>

                            <form method="POST"
                                  action="{{ route('elections.runoffs.store', $position) }}">

                                @csrf

                                <input type="hidden"
                                       name="position_id"
                                       value="{{ $position->id }}">

                                <div class="row g-3">

                                    <div class="col-md-6">

                                        <label class="form-label"
                                               for="starts-at-{{ $position->id }}">
                                            Voting Start
                                        </label>

                                        <input type="datetime-local"
                                               id="starts-at-{{ $position->id }}"
                                               name="starts_at"
                                               class="form-control"
                                               value="{{ old('position_id') == $position->id ? old('starts_at') : now()->addMinute()->format('Y-m-d\TH:i') }}"
                                               required>

                                    </div>

                                    <div class="col-md-6">

                                        <label class="form-label"
                                               for="ends-at-{{ $position->id }}">
                                            Voting End
                                        </label>

                                        <input type="datetime-local"
                                               id="ends-at-{{ $position->id }}"
                                               name="ends_at"
                                               class="form-control"
                                               value="{{ old('position_id') == $position->id ? old('ends_at') : now()->addMinutes(15)->format('Y-m-d\TH:i') }}"
                                               required>

                                    </div>

                                    <div class="col-12">

                                        <button type="submit"
                                                class="btn btn-warning"
                                                onclick="return confirm('Create a runoff election for these tied candidates?')">

                                            Create Runoff Election

                                        </button>

                                    </div>

                                </div>

                            </form>

                        </div>

                    @endif

                @else

                    @if($result['vacant_seats'] > 0)

                        <div class="alert alert-info">

                            Seats without newly elected candidates:

                            {{ $result['vacant_seats'] }}

                            <p class="mb-0 mt-1">

                                Existing active officers may retain
                                their positions if capacity permits.

                            </p>

                        </div>

                    @endif

                @endif

                @if($runoffs->isNotEmpty())

                    <div class="border rounded p-3 mt-3">

                        <h6>Runoff History</h6>

                        @foreach($runoffs as $runoff)

                            <div class="d-flex justify-content-between align-items-center py-2">

                                <span>

                                    Round {{ $runoff->round }}

                                    <span class="badge bg-secondary">
                                        {{ $runoff->currentPhase() }}
                                    </span>

                                </span>

                                <a href="{{ route('elections.runoffs.show', $runoff) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    View Details
                                </a>

                            </div>

                        @endforeach

                    </div>

                @endif

            </div>

        </div>

    @endforeach

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">

                {{ $election->results_published
                    ? 'Newly Elected Officers'
                    : 'Confirmed Election Winners' }}

            </h5>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Position</th>
                        <th>Student Name</th>
                        <th>Previous Position</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach($results as $result)

                        @foreach($result['winners'] as $winner)

                            <tr>

                                <td>
                                    {{ $result['position']->name }}
                                </td>

                                <td>
                                    {{ $winner->user?->name ?? 'Unavailable' }}
                                </td>

                                <td>
                                    {{ $winner->current_position }}
                                </td>

                            </tr>

                        @endforeach

                    @endforeach

                    @if($totalWinners === 0)

                        <tr>

                            <td colspan="3"
                                class="text-center text-muted">

                                No winners confirmed yet.

                            </td>

                        </tr>

                    @endif

                </tbody>

            </table>

        </div>

    </div>

    @if($user->isUniversityAdmin() && $election->canPublishResults())

        <div class="card shadow-sm mb-4">

            <div class="card-header">

                <h5 class="mb-0">Publish Election Results</h5>

            </div>

            <div class="card-body">

                @if($hasTie)

                    <div class="alert alert-danger">

                        Resolve all election ties before publishing
                        the final results.

                    </div>

                @else

                    <div class="alert alert-warning">

                        <strong>Before Publishing:</strong>

                        <ul class="mt-2 mb-0">

                            <li>
                                Winning candidates will receive their
                                newly elected positions.
                            </li>

                            <li>
                                Existing officers may retain seats
                                that have not been replaced.
                            </li>

                            <li>
                                Replaced officers who did not win another
                                position will become General Members.
                            </li>

                            <li>
                                Position capacities cannot be exceeded.
                            </li>

                            <li>
                                Students will be able to view the
                                official election results.
                            </li>

                            <li>
                                Published results cannot be changed
                                through this page.
                            </li>

                        </ul>

                    </div>

                @endif

                <form method="POST"
                      action="{{ route('elections.publish-results', $election) }}">

                    @csrf

                    <button type="submit"
                            class="btn btn-success"
                            @disabled($hasTie)
                            onclick="return confirm('Publish the election results and update club positions?')">

                        Publish Election Results

                    </button>

                </form>

            </div>

        </div>

    @endif

    <div class="d-flex flex-wrap gap-2">

        <a href="{{ route('elections.show', $election) }}"
           class="btn btn-outline-secondary">
            Back to Election
        </a>

        <a href="{{ route('elections.runoffs.index', $election) }}"
           class="btn btn-outline-primary">
            Runoff Elections
        </a>

        <a href="{{ route('elections.index') }}"
           class="btn btn-outline-secondary">
            All Elections
        </a>

        <a href="{{ route('dashboard') }}"
           class="btn btn-outline-secondary">
            Dashboard
        </a>

    </div>

</div>

@endsection

