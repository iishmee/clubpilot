@extends('layouts.app')

@section('title', 'Election Details · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h2 class="mb-1">{{ $election->title }}</h2>

            <p class="text-muted mb-0">
                {{ $election->club?->name }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">

            @if($election->hasEnded() && in_array($election->status, ['active', 'completed'], true))

                <a href="{{ route('elections.runoffs.index', $election) }}"
                   class="btn btn-warning">
                    Runoff Elections
                </a>

            @endif

            <a href="{{ route('elections.index') }}"
               class="btn btn-outline-secondary">
                Back to Elections
            </a>

        </div>

    </div>

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">Election Information</h5>

            <span class="badge bg-primary">
                {{ $election->currentPhase() }}
            </span>

        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">

                    <strong>Club Name</strong>

                    <p>{{ $election->club?->name }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Created By</strong>

                    <p>
                        {{ $election->creator?->name ?? 'Unavailable' }}
                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Candidate Registration Start</strong>

                    <p>
                        {{ $election->nomination_start_date?->format('d M Y, h:i A') ?? 'Not scheduled' }}
                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Candidate Registration End</strong>

                    <p>
                        {{ $election->nomination_end_date?->format('d M Y, h:i A') ?? 'Not scheduled' }}
                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Voting Start</strong>

                    <p>
                        {{ $election->start_date?->format('d M Y, h:i A') ?? 'Not scheduled' }}
                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Voting End</strong>

                    <p>
                        {{ $election->end_date?->format('d M Y, h:i A') ?? 'Not scheduled' }}
                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Current Time</strong>

                    <p>
                        {{ now()->format('d M Y, h:i A') }}
                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Timezone</strong>

                    <p>{{ config('app.timezone') }}</p>

                </div>

                <div class="col-12">

                    <strong>Description</strong>

                    <p class="mb-0">
                        {{ $election->description ?: 'No description provided.' }}
                    </p>

                </div>

            </div>

        </div>

    </div>

    @if($user->isUniversityAdmin())

        <div class="card shadow-sm mb-4">

            <div class="card-header">

                <h5 class="mb-0">Election Management</h5>

            </div>

            <div class="card-body">

                @if($election->status === 'draft')

                    <div class="alert alert-info">

                        Activate this election to allow eligible
                        students to participate during the scheduled
                        registration period.

                    </div>

                    <form action="{{ route('elections.activate', $election) }}"
                          method="POST"
                          class="d-inline-block">

                        @csrf

                        <button type="submit"
                                class="btn btn-success"
                                onclick="return confirm('Activate this election?')">

                            Activate Election

                        </button>

                    </form>

                @elseif($election->status === 'active')

                    @if($election->isNominationOpen())

                        <div class="alert alert-success">

                            Candidate registration is currently open.

                        </div>

                    @elseif($election->isVotingOpen())

                        <div class="alert alert-success">

                            Voting is currently open.

                        </div>

                    @elseif($election->canPublishResults())

                        <div class="alert alert-warning">

                            The original voting period has ended.
                            Review the results and resolve any ties
                            before publishing.

                        </div>

                        <div class="d-flex flex-wrap gap-2">

                            <a href="{{ route('elections.results', $election) }}"
                               class="btn btn-primary">

                                Calculate Results

                            </a>

                            <a href="{{ route('elections.runoffs.index', $election) }}"
                               class="btn btn-warning">

                                Manage Runoff Elections

                            </a>

                        </div>

                    @else

                        <div class="alert alert-info">

                            The election is waiting for its next
                            scheduled phase.

                        </div>

                    @endif

                @elseif($election->results_published)

                    <div class="alert alert-success">

                        Election results have been published successfully.

                    </div>

                    <a href="{{ route('elections.results', $election) }}"
                       class="btn btn-success">

                        View Published Results

                    </a>

                @elseif($election->status === 'cancelled')

                    <div class="alert alert-danger">

                        This election has been cancelled.

                    </div>

                @endif

                @if(in_array($election->status, ['draft', 'active'], true) && !$election->results_published)

                    <form action="{{ route('elections.cancel', $election) }}"
                          method="POST"
                          class="d-inline-block mt-2">

                        @csrf

                        <button type="submit"
                                class="btn btn-outline-danger"
                                onclick="return confirm('Cancel this election?')">

                            Cancel Election

                        </button>

                    </form>

                @endif

            </div>

        </div>

    @endif

    @if($user->isStudent())

        <div class="card shadow-sm mb-4">

            <div class="card-header">

                <h5 class="mb-0">My Election Information</h5>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-6">

                        <strong>Student Name</strong>

                        <p>{{ $user->name }}</p>

                    </div>

                    <div class="col-md-6">

                        <strong>Student ID</strong>

                        <p>{{ $user->student_id ?? 'Not provided' }}</p>

                    </div>

                    <div class="col-md-6">

                        <strong>Current Club Position</strong>

                        <p>

                            <span class="badge bg-primary">
                                {{ $currentPosition ?? 'Not Assigned' }}
                            </span>

                        </p>

                    </div>

                    <div class="col-md-6">

                        <strong>Eligible Election Positions</strong>

                        <div class="mt-2">

                            @forelse($eligiblePositions as $eligiblePosition)

                                <span class="badge bg-success me-1 mb-1">

                                    {{ $eligiblePosition }}

                                </span>

                            @empty

                                <span class="text-muted">

                                    No eligible positions.

                                </span>

                            @endforelse

                        </div>

                    </div>

                </div>

            </div>

        </div>

        @if($myCandidate)

            <div class="card shadow-sm mb-4">

                <div class="card-header">

                    <h5 class="mb-0">My Candidate Registration</h5>

                </div>

                <div class="card-body">

                    <div class="alert alert-success">

                        You have already registered as a candidate.
                        You cannot register for another position
                        in this election.

                    </div>

                    <p>

                        <strong>Applied Position:</strong>

                        {{ $myCandidate->position?->name }}

                    </p>

                    <p>

                        <strong>Position at Registration:</strong>

                        {{ $myCandidate->current_position }}

                    </p>

                    <p>

                        <strong>Registration Date:</strong>

                        {{ $myCandidate->registered_at?->format('d M Y, h:i A') }}

                    </p>

                    <p>

                        <strong>Status:</strong>

                        <span class="badge {{ $myCandidate->status === 'approved' ? 'bg-success' : 'bg-secondary' }}">

                            {{ ucfirst($myCandidate->status) }}

                        </span>

                    </p>

                    <p class="mb-0">

                        <strong>Manifesto:</strong>

                        {{ $myCandidate->manifesto ?: 'No manifesto provided.' }}

                    </p>

                </div>

            </div>

        @elseif($election->isNominationOpen())

            @if(empty($eligiblePositions))

                <div class="alert alert-warning">

                    You are not eligible to register as a candidate.
                    You can still vote during the voting period.

                </div>

            @else

                <div class="alert alert-info">

                    Candidate registration is open.
                    Select one of your eligible positions below.
                    You can register for only one position.

                </div>

            @endif

        @elseif($election->status === 'cancelled')

            <div class="alert alert-danger">

                This election has been cancelled.

            </div>

        @elseif(!$election->results_published)

            @if($election->nomination_start_date && now()->lt($election->nomination_start_date))

                <div class="alert alert-warning">

                    Candidate registration has not started yet.

                    Registration opens on

                    {{ $election->nomination_start_date->format('d M Y, h:i A') }}.

                </div>

            @else

                <div class="alert alert-warning">

                    Candidate registration is currently closed.

                </div>

            @endif

        @endif

        @if($election->isVotingOpen())

            <div class="card shadow-sm mb-4">

                <div class="card-header">

                    <h5 class="mb-0">Cast Your Votes</h5>

                </div>

                <div class="card-body">

                    <p>

                        You can vote once for each election position.

                    </p>

                    <p>

                        <strong>Positions Voted:</strong>

                        {{ $myVotes->count() }} /
                        {{ $election->positions->count() }}

                    </p>

                    <div class="progress mb-3">

                        <div class="progress-bar bg-success"
                             style="width: {{ ($myVotes->count() / max(1, $election->positions->count())) * 100 }}%">

                            {{ $myVotes->count() }} /
                            {{ $election->positions->count() }}

                        </div>

                    </div>

                    @if($myVotes->count() < $election->positions->count())

                        <a href="{{ route('elections.vote', $election) }}"
                           class="btn btn-success">

                            Go to Voting Page

                        </a>

                    @else

                        <div class="alert alert-success mb-0">

                            You have voted for all election positions.

                        </div>

                    @endif

                </div>

            </div>

        @endif

        @if($election->hasEnded() && $election->status === 'active' && !$election->results_published)

            <div class="card shadow-sm border-warning mb-4">

                <div class="card-header">

                    <h5 class="mb-0">Runoff Elections</h5>

                </div>

                <div class="card-body">

                    <p>

                        The original voting period has ended.
                        If candidates receive tied votes, the administrator
                        may schedule additional voting rounds.

                    </p>

                    <a href="{{ route('elections.runoffs.index', $election) }}"
                       class="btn btn-warning">

                        View Runoff Elections

                    </a>

                </div>

            </div>

        @endif

        @if($election->results_published)

            <div class="alert alert-success">

                <h5>Election Results Published</h5>

                <p>

                    The official election results are now available.

                </p>

                <a href="{{ route('elections.results', $election) }}"
                   class="btn btn-success">

                    View Election Results

                </a>

            </div>

        @endif

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">

                Election Positions and Candidates

            </h5>

        </div>

        <div class="card-body">

            @foreach($election->positions as $position)

                @php

                    $visibleCandidates = $user->isUniversityAdmin()
                        ? $position->candidates
                        : $position->candidates->where('status', 'approved');

                    $isEligible = in_array(
                        $position->name,
                        $eligiblePositions,
                        true
                    );

                @endphp

                <div class="border rounded p-3 mb-4">

                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">

                        <h5 class="mb-0">

                            {{ $position->name }}

                        </h5>

                        <span class="badge bg-primary">

                            {{ $position->seats }}

                            {{ $position->seats === 1 ? 'Seat' : 'Seats' }}

                        </span>

                    </div>

                    <p class="text-muted">

                        <strong>Eligible Current Positions:</strong>

                        {{ implode(', ', \App\Models\ElectionPosition::eligiblePositionsFor($position->name)) }}

                    </p>

                    @if($user->isStudent())

                        @if($isEligible)

                            <span class="badge bg-success mb-3">

                                You are eligible

                            </span>

                        @else

                            <span class="badge bg-secondary mb-3">

                                Not eligible

                            </span>

                        @endif

                    @endif

                    @if($visibleCandidates->isEmpty())

                        <div class="alert alert-light border">

                            No candidates registered for this position.

                        </div>

                    @else

                        <div class="table-responsive mb-3">

                            <table class="table table-bordered align-middle mb-0">

                                <thead class="table-light">

                                    <tr>

                                        <th>SL</th>

                                        <th>Candidate Name</th>

                                        <th>Previous Position</th>

                                        <th>Manifesto</th>

                                        <th>Status</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    @foreach($visibleCandidates as $candidate)

                                        <tr>

                                            <td>{{ $loop->iteration }}</td>

                                            <td class="fw-semibold">

                                                {{ $candidate->user?->name ?? 'Unavailable' }}

                                            </td>

                                            <td>

                                                {{ $candidate->current_position }}

                                            </td>

                                            <td>

                                                {{ $candidate->manifesto ?: 'Not provided' }}

                                            </td>

                                            <td>

                                                @if($election->results_published && $candidate->is_winner)

                                                    <span class="badge bg-success">

                                                        Elected

                                                    </span>

                                                @elseif($election->results_published)

                                                    <span class="badge bg-secondary">

                                                        Not Elected

                                                    </span>

                                                @elseif($candidate->status === 'approved')

                                                    <span class="badge bg-success">

                                                        Approved

                                                    </span>

                                                @else

                                                    <span class="badge bg-secondary">

                                                        {{ ucfirst($candidate->status) }}

                                                    </span>

                                                @endif

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    @endif

                    @if($user->isStudent())

                        @if($myCandidate && $myCandidate->election_position_id == $position->id)

                            <div class="alert alert-success mb-0">

                                You are registered for this position.

                            </div>

                        @elseif($myCandidate && $isEligible)

                            <button type="button"
                                    class="btn btn-secondary"
                                    disabled>

                                Already Registered for Another Position

                            </button>

                        @elseif($isEligible && $election->isNominationOpen())

                            <form action="{{ route('elections.register-candidate', $election) }}"
                                  method="POST">

                                @csrf

                                <input type="hidden"
                                       name="election_position_id"
                                       value="{{ $position->id }}">

                                <div class="mb-3">

                                    <label for="manifesto-{{ $position->id }}"
                                           class="form-label">

                                        Election Manifesto (Optional)

                                    </label>

                                    <textarea name="manifesto"
                                              id="manifesto-{{ $position->id }}"
                                              class="form-control"
                                              rows="3"
                                              maxlength="3000"
                                              placeholder="Explain why members should vote for you.">{{ old('election_position_id') == $position->id ? old('manifesto') : '' }}</textarea>

                                </div>

                                <button type="submit"
                                        class="btn btn-success"
                                        onclick="return confirm('Register as a candidate for this position?')">

                                    Register for {{ $position->name }}

                                </button>

                            </form>

                        @elseif($isEligible)

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    disabled>

                                Registration Closed

                            </button>

                        @endif

                    @endif

                </div>

            @endforeach

        </div>

    </div>

</div>

@endsection
