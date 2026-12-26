@extends('layouts.app')

@section('title', 'Club Position Management')

@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h2 mb-1">Club Position Management</h1>
        <p class="text-secondary mb-0">Assign and manage leadership positions for club members.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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

@if($clubs->isNotEmpty())

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('club-positions.index') }}">
                <label class="form-label fw-semibold">Select Club</label>
                <div class="row g-2">
                    <div class="col-md-9">
                        <select name="club_id" class="form-select" onchange="this.form.submit()">
                            @foreach($clubs as $club)
                                <option value="{{ $club->id }}"
                                    {{ $selectedClub && $selectedClub->id == $club->id ? 'selected' : '' }}>
                                    {{ $club->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-outline-primary w-100">
                            View Club
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($selectedClub)

        <div class="row g-3 mb-4">
            @foreach($positionSummary as $position => $summary)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h3 class="h6 text-secondary">{{ $position }}</h3>

                            <div class="d-flex align-items-baseline gap-1">
                                <span class="h3 mb-0">{{ $summary['assigned'] }}</span>
                                <span class="text-secondary">
                                    / {{ $summary['capacity'] ?? '∞' }}
                                </span>
                            </div>

                            <div class="progress mt-3" style="height: 6px;">
                                @php
                                    $percentage = $summary['capacity']
                                        ? min(100, ($summary['assigned'] / $summary['capacity']) * 100)
                                        : 0;
                                @endphp

                                <div class="progress-bar {{ $summary['is_full'] ? 'bg-danger' : 'bg-primary' }}"
                                     style="width: {{ $percentage }}%">
                                </div>
                            </div>

                            <small class="text-secondary">
                                {{ $summary['is_full'] ? 'Position Full' : ($summary['remaining'] === null ? 'Unlimited capacity' : $summary['remaining'] . ' vacancies remaining') }}
                            </small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white p-3">
                <h2 class="h5 mb-0">Assign Club Position</h2>
            </div>

            <div class="card-body">
                @if($unassignedMembers->isNotEmpty())

                    <form method="POST" action="{{ route('club-positions.store') }}">
                        @csrf

                        <input type="hidden" name="club_id" value="{{ $selectedClub->id }}">

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Select Member</label>

                                <select name="user_id" class="form-select" required>
                                    <option value="">Choose a member</option>

                                    @foreach($unassignedMembers as $membership)
                                        <option value="{{ $membership->user_id }}"
                                            {{ old('user_id') == $membership->user_id ? 'selected' : '' }}>
                                            {{ $membership->user->name }}
                                            ({{ $membership->user->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-5">
                                <label class="form-label">Select Position</label>

                                <select name="position" class="form-select" required>
                                    <option value="">Choose a position</option>

                                    @foreach($positionSummary as $position => $summary)
                                        @if(!$summary['is_full'])
                                            <option value="{{ $position }}"
                                                {{ old('position') === $position ? 'selected' : '' }}>
                                                {{ $position }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    Assign
                                </button>
                            </div>
                        </div>
                    </form>

                @elseif($assignments->isNotEmpty())
                    <div class="alert alert-info mb-0">
                        All active club members have already received a position.
                    </div>
                @else
                    <div class="alert alert-info mb-0">
                        No active members are available for position assignment.
                    </div>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white p-3">
                <h2 class="h5 mb-0">Current Position Assignments</h2>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Member</th>
                            <th>Email</th>
                            <th>Position</th>
                            <th>Assigned By</th>
                            <th>Assigned Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($assignments as $assignment)
                            <tr>
                                <td class="fw-semibold">
                                    {{ $assignment->user->name }}
                                </td>

                                <td>{{ $assignment->user->email }}</td>

                                <td>
                                    <span class="badge text-bg-primary">
                                        {{ $assignment->position }}
                                    </span>
                                </td>

                                <td>
                                    {{ $assignment->assignedBy->name ?? 'N/A' }}
                                </td>

                                <td>
                                    {{ $assignment->assigned_at?->format('d M Y') ?? 'N/A' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-secondary">
                                    No positions have been assigned yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @endif

@else
    <div class="alert alert-info">
        No clubs are currently available.
    </div>
@endif

@endsection

