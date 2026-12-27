
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="mb-1">Cast Your Votes</h2>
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
            <h5 class="mb-0">Voter Information</h5>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">
                    <strong>Student Name</strong>
                    <p>{{ $student->name }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Student ID</strong>
                    <p>{{ $student->student_id ?? 'Not provided' }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Club</strong>
                    <p>{{ $election->club?->name }}</p>
                </div>

                <div class="col-md-6">
                    <strong>Voting Deadline</strong>
                    <p>
                        {{ $election->end_date->format('d M Y, h:i A') }}
                    </p>
                </div>

            </div>

            @php
                $availablePositions = $election->positions
                    ->filter(fn ($position) =>
                        $position->candidates->isNotEmpty()
                        || $myVotes->has($position->id)
                    );

                $totalPositions = $availablePositions->count();

                $completedVotes = $myVotes->count();

                $progress = $totalPositions > 0
                    ? min(100, ($completedVotes / $totalPositions) * 100)
                    : 0;
            @endphp

            <div class="mt-3">

                <div class="d-flex justify-content-between mb-2">
                    <strong>Voting Progress</strong>
                    <strong>
                        {{ $completedVotes }} / {{ $totalPositions }}
                    </strong>
                </div>

                <div class="progress" style="height: 22px;">

                    <div class="progress-bar bg-success"
                         role="progressbar"
                         style="width: {{ $progress }}%;"
                         aria-valuenow="{{ $progress }}"
                         aria-valuemin="0"
                         aria-valuemax="100">

                        {{ round($progress) }}%

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="alert alert-info">

        <h5>Voting Instructions</h5>

        <ul class="mb-0">
            <li>You can vote once for each election position.</li>
            <li>Select only one candidate for each position.</li>
            <li>You can vote in multiple election positions.</li>
            <li>Submitted votes cannot be changed.</li>
            <li>Election results will be available after publication.</li>
        </ul>

    </div>

    @if($totalPositions > 0 && $completedVotes >= $totalPositions)

        <div class="alert alert-success">

            <h5>Voting Completed</h5>

            <p class="mb-0">
                You have voted for all currently available
                election positions.
            </p>

        </div>

    @endif

    @foreach($election->positions as $position)

        @php
            $existingVote = $myVotes->get($position->id);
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

                @if($existingVote)

                    <div class="alert alert-success mb-0">

                        <h6>Vote Submitted Successfully</h6>

                        <p>
                            <strong>Your Selected Candidate:</strong>

                            {{ $existingVote->candidate?->user?->name ?? 'Unavailable' }}
                        </p>

                        <p class="mb-0">
                            <strong>Voted At:</strong>

                            {{ $existingVote->voted_at?->format('d M Y, h:i A') }}
                        </p>

                    </div>

                @elseif($position->candidates->isEmpty())

                    <div class="alert alert-light border mb-0">
                        No eligible candidates are available
                        for this position.
                    </div>

                @else

                    <form action="{{ route('elections.cast-vote', $election) }}"
                          method="POST">

                        @csrf

                        <p class="text-muted">
                            Select your preferred candidate
                            for {{ $position->name }}.
                        </p>

                        @foreach($position->candidates as $candidate)

                            <div class="border rounded p-3 mb-3">

                                <div class="form-check">

                                    <input
                                        type="radio"
                                        class="form-check-input"
                                        name="candidate_id"
                                        id="candidate_{{ $candidate->id }}"
                                        value="{{ $candidate->id }}"
                                        @checked(old('candidate_id') == $candidate->id)
                                        required
                                    >

                                    <label class="form-check-label w-100"
                                           for="candidate_{{ $candidate->id }}">

                                        <h5 class="mb-2">

                                            {{ $candidate->user?->name ?? 'Unavailable' }}

                                        </h5>

                                        <p class="mb-2">

                                            <strong>Current Position at Registration:</strong>

                                            {{ $candidate->current_position }}

                                        </p>

                                        <p class="mb-0">

                                            <strong>Manifesto:</strong>

                                            {{ $candidate->manifesto ?: 'No manifesto provided.' }}

                                        </p>

                                    </label>

                                </div>

                            </div>

                        @endforeach

                        <button
                            type="submit"
                            class="btn btn-success"
                            onclick="return confirm('Are you sure you want to submit this vote? Your vote cannot be changed.')"
                        >
                            Submit Vote for {{ $position->name }}
                        </button>

                    </form>

                @endif

            </div>

        </div>

    @endforeach

    <div class="d-flex gap-2 mt-4">

        <a href="{{ route('elections.show', $election) }}"
           class="btn btn-outline-primary">
            Back to Election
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
