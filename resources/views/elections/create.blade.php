
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Create Club Election</h2>
            <p class="text-muted mb-0">
                Schedule a new club officer election.
            </p>
        </div>

        <a href="{{ route('elections.index') }}"
           class="btn btn-outline-secondary">
            Back to Elections
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('elections.store') }}" method="POST">

        @csrf

        <div class="card shadow-sm mb-4">

            <div class="card-header">
                <h5 class="mb-0">Election Information</h5>
            </div>

            <div class="card-body">

                <div class="mb-3">
                    <label for="club_id" class="form-label">
                        Select Club
                    </label>

                    <select
                        id="club_id"
                        name="club_id"
                        class="form-select"
                        @disabled($clubs->isEmpty())
                        required
                    >

                        <option value="">Select a club</option>

                        @foreach($clubs as $club)
                            <option
                                value="{{ $club->id }}"
                                @selected(old('club_id') == $club->id)
                            >
                                {{ $club->name }}
                            </option>
                        @endforeach

                    </select>

                    @if($clubs->isEmpty())
                        <small class="text-danger">
                            No clubs are currently available for a new election.
                        </small>
                    @endif

                </div>

                <div class="mb-3">
                    <label for="title" class="form-label">
                        Election Title
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        class="form-control"
                        value="{{ old('title') }}"
                        placeholder="Enter election title"
                        maxlength="255"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">
                        Election Description (Optional)
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                        rows="4"
                        maxlength="5000"
                        placeholder="Enter election details"
                    >{{ old('description') }}</textarea>
                </div>

            </div>

        </div>

        <div class="card shadow-sm mb-4">

            <div class="card-header">
                <h5 class="mb-0">Candidate Registration Schedule</h5>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-6">

                        <label for="nomination_start_date"
                               class="form-label">
                            Registration Start Date and Time
                        </label>

                        <input
                            type="datetime-local"
                            id="nomination_start_date"
                            name="nomination_start_date"
                            class="form-control"
                            value="{{ old('nomination_start_date') }}"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label for="nomination_end_date"
                               class="form-label">
                            Registration End Date and Time
                        </label>

                        <input
                            type="datetime-local"
                            id="nomination_end_date"
                            name="nomination_end_date"
                            class="form-control"
                            value="{{ old('nomination_end_date') }}"
                            required
                        >

                    </div>

                </div>

                <div class="alert alert-info mt-3 mb-0">
                    Eligible club members can register as candidates
                    during this period.
                </div>

            </div>

        </div>

        <div class="card shadow-sm mb-4">

            <div class="card-header">
                <h5 class="mb-0">Voting Schedule</h5>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-6">

                        <label for="start_date"
                               class="form-label">
                            Voting Start Date and Time
                        </label>

                        <input
                            type="datetime-local"
                            id="start_date"
                            name="start_date"
                            class="form-control"
                            value="{{ old('start_date') }}"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label for="end_date"
                               class="form-label">
                            Voting End Date and Time
                        </label>

                        <input
                            type="datetime-local"
                            id="end_date"
                            name="end_date"
                            class="form-control"
                            value="{{ old('end_date') }}"
                            required
                        >

                    </div>

                </div>

                <div class="alert alert-info mt-3 mb-0">
                    Voting must begin after or when candidate registration closes.
                    Only active members of the selected club can vote.
                </div>

                <small class="text-muted d-block mt-2">
                    Application timezone: {{ config('app.timezone') }}
                </small>

            </div>

        </div>

        <div class="card shadow-sm mb-4">

            <div class="card-header">
                <h5 class="mb-0">Election Positions and Eligibility</h5>
            </div>

            <div class="card-body">

                <div class="table-responsive">

                    <table class="table table-bordered align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>SL</th>
                                <th>Election Position</th>
                                <th>Available Seats</th>
                                <th>Eligible Current Positions</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach(\App\Models\ElectionPosition::POSITIONS as $position)

                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td>
                                        <strong>{{ $position }}</strong>
                                    </td>

                                    <td>
                                        {{ \App\Models\ElectionPosition::capacityFor($position) }}
                                    </td>

                                    <td>
                                        {{ implode(', ', \App\Models\ElectionPosition::eligiblePositionsFor($position)) }}
                                    </td>
                                </tr>

                            @endforeach

                        </tbody>

                        <tfoot class="table-light">
                            <tr>
                                <th colspan="2">Total Seats</th>
                                <th>
                                    {{ array_sum(\App\Models\ElectionPosition::SEAT_CAPACITIES) }}
                                </th>
                                <th></th>
                            </tr>
                        </tfoot>

                    </table>

                </div>

            </div>

        </div>

        <div class="card shadow-sm mb-4">

            <div class="card-header">
                <h5 class="mb-0">Election Rules</h5>
            </div>

            <div class="card-body">

                <ul class="mb-0">
                    <li>
                        Only active members of the selected club
                        can participate.
                    </li>

                    <li>
                        Candidates must meet the position eligibility
                        requirements.
                    </li>

                    <li>
                        Each candidate can compete for only one position.
                    </li>

                    <li>
                        Each student can vote once for each election position.
                    </li>

                    <li>
                        Students can vote for all four election positions.
                    </li>

                    <li>
                        Election results can only be published
                        after voting closes.
                    </li>
                </ul>

            </div>

        </div>

        <div class="alert alert-warning">
            The election will initially be saved as a draft.
            You must activate it before students can participate.
        </div>

        <div class="d-flex gap-2">

            <button
                type="submit"
                class="btn btn-primary"
                @disabled($clubs->isEmpty())
            >
                Create Election
            </button>

            <a href="{{ route('elections.index') }}"
               class="btn btn-outline-secondary">
                Cancel
            </a>

        </div>

    </form>

</div>
@endsection
