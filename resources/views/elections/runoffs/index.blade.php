@extends('layouts.app')

@section('title', 'Runoff Elections · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="mb-1">Runoff Elections</h2>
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

    @if($runoffs->isEmpty())

        <div class="alert alert-info">
            No runoff elections have been scheduled.
        </div>

    @else

        <div class="card shadow-sm">

            <div class="card-header">
                <h5 class="mb-0">Available Runoff Rounds</h5>
            </div>

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th>Position</th>
                            <th>Round</th>
                            <th>Available Seats</th>
                            <th>Candidates</th>
                            <th>Voting Start</th>
                            <th>Voting End</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        @foreach($runoffs as $runoff)

                            <tr>

                                <td class="fw-semibold">
                                    {{ $runoff->position->name }}
                                </td>

                                <td>
                                    Round {{ $runoff->round }}
                                </td>

                                <td>
                                    {{ $runoff->seats }}
                                </td>

                                <td>
                                    {{ $runoff->candidates->count() }}
                                </td>

                                <td>
                                    {{ $runoff->starts_at->format('d M Y, h:i A') }}
                                </td>

                                <td>
                                    {{ $runoff->ends_at->format('d M Y, h:i A') }}
                                </td>

                                <td>

                                    <span class="badge {{ $runoff->isVotingOpen() ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $runoff->currentPhase() }}
                                    </span>

                                </td>

                                <td>

                                    <a href="{{ route('elections.runoffs.show', $runoff) }}"
                                       class="btn btn-sm btn-primary">

                                        @if($user->isStudent() && $runoff->isVotingOpen())
                                            Participate
                                        @else
                                            View Details
                                        @endif

                                    </a>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

    @endif

    @if($user->isUniversityAdmin() && $election->canPublishResults())

        <div class="mt-4">

            <a href="{{ route('elections.results', $election) }}"
               class="btn btn-primary">
                Review Election Results
            </a>

        </div>

    @elseif($election->results_published)

        <div class="mt-4">

            <a href="{{ route('elections.results', $election) }}"
               class="btn btn-success">
                View Official Results
            </a>

        </div>

    @endif

</div>

@endsection
