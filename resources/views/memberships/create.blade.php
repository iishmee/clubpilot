
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <h2 class="mb-4">Club Membership Application</h2>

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
            <h5 class="mb-0">Student Information</h5>
        </div>

        <div class="card-body">

            <form action="{{ route('memberships.store') }}" method="POST">

                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">
                        Student Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="{{ $canEditStudentName ? old('name', $student->hasDefaultStudentName() ? '' : $student->name) : $student->name }}"
                        placeholder="Enter your full name"
                        maxlength="255"
                        @readonly(!$canEditStudentName)
                        required
                    >

                    @if(!$canEditStudentName)
                        <small class="text-muted">
                            Your registered name has been automatically loaded.
                        </small>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        class="form-control"
                        value="{{ $student->email }}"
                        readonly
                    >
                </div>

                <div class="mb-3">
                    <label for="student_id" class="form-label">
                        Student ID
                    </label>

                    <input
                        type="text"
                        id="student_id"
                        name="student_id"
                        class="form-control"
                        value="{{ filled($student->student_id) ? $student->student_id : old('student_id') }}"
                        placeholder="Enter your student ID"
                        maxlength="50"
                        @readonly(filled($student->student_id))
                        required
                    >

                    @if(filled($student->student_id))
                        <small class="text-muted">
                            Your registered student ID cannot be changed.
                        </small>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="department" class="form-label">
                        Department
                    </label>

                    <input
                        type="text"
                        id="department"
                        name="department"
                        class="form-control"
                        value="{{ $hasStudentProfile ? $student->department : old('department', $student->department) }}"
                        placeholder="Enter your department"
                        maxlength="150"
                        @readonly($hasStudentProfile)
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="semester" class="form-label">
                        Semester
                    </label>

                    <input
                        type="text"
                        id="semester"
                        name="semester"
                        class="form-control"
                        value="{{ old('semester', $student->semester) }}"
                        placeholder="Enter your current semester"
                        maxlength="50"
                        required
                    >
                </div>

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
                            No additional clubs are available for application.
                        </small>
                    @endif
                </div>

                <div class="mb-3">
                    <label for="application_message" class="form-label">
                        Application Message (Optional)
                    </label>

                    <textarea
                        id="application_message"
                        name="application_message"
                        class="form-control"
                        rows="4"
                        maxlength="2000"
                        placeholder="Why do you want to join this club?"
                    >{{ old('application_message') }}</textarea>
                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                    @disabled($clubs->isEmpty())
                >
                    Submit Application
                </button>

            </form>

        </div>

    </div>

    <div class="card shadow-sm">

        <div class="card-header">
            <h5 class="mb-0">My Club Applications</h5>
        </div>

        <div class="card-body">

            @if($existingMemberships->isEmpty())

                <p class="text-muted mb-0">
                    You have not applied to any clubs yet.
                </p>

            @else

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>SL</th>
                                <th>Club Name</th>
                                <th>Application Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($existingMemberships as $membership)

                                <tr>

                                    <td>{{ $loop->iteration }}</td>

                                    <td>
                                        {{ $membership->club?->name ?? 'Unavailable' }}
                                    </td>

                                    <td>
                                        {{ $membership->applied_at?->format('d M Y') ?? 'N/A' }}
                                    </td>

                                    <td>

                                        @switch($membership->status)

                                            @case('pending')
                                                <span class="badge bg-warning text-dark">
                                                    Pending
                                                </span>
                                                @break

                                            @case('active')
                                                <span class="badge bg-success">
                                                    Active
                                                </span>
                                                @break

                                            @case('rejected')
                                                <span class="badge bg-danger">
                                                    Rejected
                                                </span>
                                                @break

                                            @case('invited')
                                                <span class="badge bg-info text-dark">
                                                    Invited
                                                </span>
                                                @break

                                            @case('inactive')
                                                <span class="badge bg-secondary">
                                                    Inactive
                                                </span>
                                                @break

                                            @case('graduated')
                                                <span class="badge bg-primary">
                                                    Graduated
                                                </span>
                                                @break

                                            @default
                                                <span class="badge bg-secondary">
                                                    {{ ucfirst($membership->status) }}
                                                </span>

                                        @endswitch

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endif

        </div>

    </div>

</div>
@endsection
