
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="mb-1">Club Officer Elections</h2>

            @if($user->isUniversityAdmin())
                <p class="text-muted mb-0">
                    Create and manage club elections.
                </p>
            @else
                <p class="text-muted mb-0">
                    Participate in elections for your clubs.
                </p>
            @endif
        </div>

        @if($user->isUniversityAdmin())
            <a href="{{ route('elections.create') }}"
               class="btn btn-primary">
                + Create Election
            </a>
        @endif

    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header">
            <h5 class="mb-0">Election Positions</h5>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 text-center h-100">
                        <h5>President</h5>
                        <h2 class="text-primary">1</h2>
                        <span class="text-muted">Seat</span>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 text-center h-100">
                        <h5>Director</h5>
                        <h2 class="text-primary">1</h2>
                        <span class="text-muted">Seat</span>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 text-center h-100">
                        <h5>Vice President</h5>
                        <h2 class="text-primary">2</h2>
                        <span class="text-muted">Seats</span>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 text-center h-100">
                        <h5>Assistant Director</h5>
                        <h2 class="text-primary">2</h2>
                        <span class="text-muted">Seats</span>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <div class="card shadow-sm">

        <div class="card-header">
            <h5 class="mb-0">
                {{ $user->isUniversityAdmin() ? 'All Club Elections' : 'My Club Elections' }}
            </h5>
        </div>

        <div class="card-body">

            @if($elections->isEmpty())

                <div class="text-center py-5">

                    <h5>No Elections Available</h5>

                    @if($user->isUniversityAdmin())

                        <p class="text-muted">
                            No elections have been created yet.
                        </p>

                        <a href="{{ route('elections.create') }}"
                           class="btn btn-primary">
                            Create First Election
                        </a>

                    @else

                        <p class="text-muted">
                            There are currently no available elections
                            for your active club memberships.
                        </p>

                    @endif

                </div>

            @else

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>SL</th>
                                <th>Election Title</th>
                                <th>Club</th>
                                <th>Voting Start</th>
                                <th>Voting End</th>
                                <th>Candidates</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($elections as $election)

                                <tr>

                                    <td>
                                        {{ $elections->firstItem() + $loop->index }}
                                    </td>

                                    <td>
                                        <strong>
                                            {{ $election->title }}
                                        </strong>
                                    </td>

                                    <td>
                                        {{ $election->club?->name ?? 'Unavailable' }}
                                    </td>

                                    <td>
                                        {{ $election->start_date->format('d M Y') }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $election->start_date->format('h:i A') }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $election->end_date->format('d M Y') }}
                                        <br>
                                        <small class="text-muted">
                                            {{ $election->end_date->format('h:i A') }}
                                        </small>
                                    </td>

                                    <td>
                                        {{ $election->candidates_count }}
                                    </td>

                                    <td>

                                        @if($election->status === 'cancelled')

                                            <span class="badge bg-danger">
                                                Cancelled
                                            </span>

                                        @elseif($election->results_published)

                                            <span class="badge bg-success">
                                                Results Published
                                            </span>

                                        @elseif($election->status === 'draft')

                                            <span class="badge bg-secondary">
                                                Draft
                                            </span>

                                        @elseif($election->isNominationOpen())

                                            <span class="badge bg-info text-dark">
                                                Registration Open
                                            </span>

                                        @elseif($election->isVotingOpen())

                                            <span class="badge bg-success">
                                                Voting Open
                                            </span>

                                        @elseif($election->hasEnded())

                                            <span class="badge bg-warning text-dark">
                                                Awaiting Results
                                            </span>

                                        @else

                                            <span class="badge bg-primary">
                                                {{ $election->currentPhase() }}
                                            </span>

                                        @endif

                                    </td>

                                    <td>

                                        <div class="d-flex flex-wrap gap-2">

                                            <a href="{{ route('elections.show', $election) }}"
                                               class="btn btn-sm btn-outline-primary">

                                                {{ $user->isUniversityAdmin() ? 'Manage' : 'View' }}

                                            </a>

                                            @if($user->isStudent() && $election->isVotingOpen())

                                                <a href="{{ route('elections.vote', $election) }}"
                                                   class="btn btn-sm btn-success">
                                                    Vote
                                                </a>

                                            @endif

                                            @if($election->results_published)

                                                <a href="{{ route('elections.results', $election) }}"
                                                   class="btn btn-sm btn-outline-success">
                                                    Results
                                                </a>

                                            @elseif($user->isUniversityAdmin() && $election->canPublishResults())

                                                <a href="{{ route('elections.results', $election) }}"
                                                   class="btn btn-sm btn-outline-warning">
                                                    Calculate Results
                                                </a>

                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <div class="mt-3">
                    {{ $elections->links() }}
                </div>

            @endif

        </div>

    </div>

    <div class="mt-4">

        <a href="{{ route('dashboard') }}"
           class="btn btn-outline-secondary">
            Back to Dashboard
        </a>

    </div>

</div>
@endsection
