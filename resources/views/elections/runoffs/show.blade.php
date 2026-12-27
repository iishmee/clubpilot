@extends('layouts.app')

@section('title', 'Runoff Voting · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">
                {{ $runoff->position->name }} Runoff
            </h2>

            <h5>{{ $election->title }}</h5>

            <p class="text-muted mb-0">
                {{ $election->club?->name }} —
                Round {{ $runoff->round }}
            </p>

        </div>

        <a href="{{ route('elections.runoffs.index', $election) }}"
           class="btn btn-outline-secondary">
            Back to Runoff Elections
        </a>

    </div>

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">Runoff Information</h5>

            <span class="badge {{ $runoff->isVotingOpen() ? 'bg-success' : 'bg-secondary' }}">
                {{ $runoff->currentPhase() }}
            </span>

        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">
                    <strong>Election Position</strong>
                    <p>{{ $runoff->position->name }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Remaining Seats</strong>
                    <p>{{ $runoff->seats }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Runoff Round</strong>
                    <p>{{ $runoff->round }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Number of Candidates</strong>
                    <p>{{ $runoff->candidates->count() }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Voting Start</strong>
                    <p>
                        {{ $runoff->starts_at->format('d M Y, h:i A') }}
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Voting End</strong>
                    <p>
                        {{ $runoff->ends_at->format('d M Y, h:i A') }}
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Current Time</strong>
                    <p>
                        {{ now()->format('d M Y, h:i A') }}
                    </p>
                </div>

                <div class="col-md-6">
                    <strong>Created By</strong>
                    <p>{{ $runoff->creator?->name ?? 'Unavailable' }}</p>
                </div>

            </div>

        </div>

    </div>

    @if($election->status === 'cancelled')

        <div class="alert alert-danger">
            This election has been cancelled.
        </div>

    @elseif($election->results_published)

        <div class="alert alert-success">
            The official election results have been published.
        </div>

    @elseif($runoff->isVotingOpen())

        <div class="alert alert-info">
            Runoff voting is currently open.
        </div>

    @elseif($runoff->hasEnded())

        <div class="alert alert-warning">
            The runoff voting period has ended.
        </div>

    @else

        <div class="alert alert-info">
            Runoff voting has not started yet.
        </div>

    @endif

    @if($myBallot)

        <div class="card shadow-sm border-success mb-4">

            <div class="card-body">

                <h5 class="text-success">
                    Your Vote Has Been Submitted
                </h5>

                <p>
                    <strong>Selected Candidate:</strong>
                    {{ $myBallot->candidate?->user?->name ?? 'Unavailable' }}
                </p>

                <p class="mb-0">
                    <strong>Voting Time:</strong>
                    {{ $myBallot->voted_at?->format('d M Y, h:i A') }}
                </p>

            </div>

        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h5 class="mb-0">Runoff Candidates</h5>
        </div>

        <div class="card-body">

            @if($canVote)

                <div class="alert alert-info">
                    Select one candidate to submit your vote.
                    You can vote only once in this runoff round.
                </div>

            @endif

            @if($runoff->candidates->isEmpty())

                <div class="alert alert-warning mb-0">
                    No runoff candidates are available.
                </div>

            @else

                @if($canVote)

                    <form method="POST"
                          action="{{ route('elections.runoffs.vote', $runoff) }}">

                        @csrf

                @endif

                <div class="table-responsive">

                    <table class="table table-bordered align-middle">

                        <thead class="table-light">

                            <tr>

                                @if($canVote)
                                    <th>Select</th>
                                @endif

                                <th>Candidate Name</th>
                                <th>Previous Position</th>
                                <th>Manifesto</th>
                                <th>Status</th>

                                @if($canViewResults)
                                    <th>Runoff Votes</th>
                                @endif

                            </tr>

                        </thead>

                        <tbody>

                            @foreach($runoff->candidates as $candidate)

                                @php

                                    $candidateActive = $activeMemberIds
                                        ->contains($candidate->user_id)
                                        && $candidate->status === 'approved';

                                @endphp

                                <tr>

                                    @if($canVote)

                                        <td>

                                            <input type="radio"
                                                   class="form-check-input"
                                                   name="candidate_id"
                                                   value="{{ $candidate->id }}"
                                                   @checked(old('candidate_id') == $candidate->id)
                                                   @disabled(!$candidateActive)
                                                   required>

                                        </td>

                                    @endif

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

                                        @if($candidateActive)

                                            <span class="badge bg-success">
                                                Eligible
                                            </span>

                                        @else

                                            <span class="badge bg-secondary">
                                                Ineligible
                                            </span>

                                        @endif

                                    </td>

                                    @if($canViewResults)

                                        <td class="fw-semibold">
                                            {{ $voteCounts->get($candidate->id, 0) }}
                                        </td>

                                    @endif

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                @if($canVote)

                    <button type="submit"
                            class="btn btn-success"
                            onclick="return confirm('Submit your runoff vote? Your vote cannot be changed.')"
                            @disabled(!$runoff->candidates->contains(fn ($candidate) => $activeMemberIds->contains($candidate->user_id) && $candidate->status === 'approved'))>

                        Submit Runoff Vote

                    </button>

                    </form>

                @endif

            @endif

        </div>

    </div>

    @if($canViewResults)

        <div class="card shadow-sm mb-4">

            <div class="card-body">

                <h5>Runoff Voting Summary</h5>

                <p class="mb-0">
                    <strong>Total Votes:</strong>
                    {{ $voteCounts->sum() }}
                </p>

            </div>

        </div>

    @endif

    <div class="d-flex flex-wrap gap-2">

        <a href="{{ route('elections.show', $election) }}"
           class="btn btn-outline-secondary">
            Back to Main Election
        </a>

        @if($user->isUniversityAdmin() && $election->canPublishResults())

            <a href="{{ route('elections.results', $election) }}"
               class="btn btn-primary">
                Review Election Results
            </a>

        @elseif($election->results_published)

            <a href="{{ route('elections.results', $election) }}"
               class="btn btn-success">
                View Official Results
            </a>

        @endif

    </div>

</div>

@endsection
