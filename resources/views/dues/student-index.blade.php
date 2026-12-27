@extends('layouts.app')

@section('title', 'My Club Dues · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">My Club Dues</h2>

            <p class="text-muted mb-0">
                View your assigned fees and payment status.
            </p>

        </div>

        <a href="{{ route('dashboard') }}"
           class="btn btn-outline-secondary">

            Back to Dashboard

        </a>

    </div>

    @if(session('success'))

        <div class="alert alert-success">

            {{ session('success') }}

        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">

                    <strong>Student Name</strong>

                    <p class="mb-0">{{ $user->name }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Student ID</strong>

                    <p class="mb-0">
                        {{ $user->student_id ?? 'Not provided' }}
                    </p>

                </div>

            </div>

        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6>Total Assigned Fees</h6>

                    <h3 class="text-primary">

                        ৳{{ number_format($summary['total_expected'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6>Total Paid</h6>

                    <h3 class="text-success">

                        ৳{{ number_format($summary['total_collected'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6>Outstanding Dues</h6>

                    <h3 class="text-danger">

                        ৳{{ number_format($summary['total_outstanding'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6>Overdue Dues</h6>

                    <h3 class="text-danger">

                        ৳{{ number_format($summary['overdue_amount'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

    </div>

    @if($summary['pending_count'] > 0)

        <div class="alert alert-info">

            You have {{ $summary['pending_count'] }}
            payment submission(s) waiting for administrator verification.

        </div>

    @endif

    @if($summary['overdue_count'] > 0)

        <div class="alert alert-warning">

            You have {{ $summary['overdue_count'] }}
            overdue fee(s). Please review your outstanding dues.

        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">My Assigned Club Fees</h5>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Club Name</th>
                        <th>Fee Title</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($memberDues as $dues)

                        @php

                            $status = $dues->displayStatus();

                            $badgeClass = match($status) {
                                'Paid' => 'bg-success',
                                'Pending Verification' => 'bg-warning text-dark',
                                'Overdue' => 'bg-danger',
                                default => 'bg-secondary',
                            };

                        @endphp

                        <tr>

                            <td class="fw-semibold">

                                {{ $dues->charge?->club?->name }}

                            </td>

                            <td>

                                {{ $dues->charge?->title }}

                            </td>

                            <td>

                                {{ $dues->charge?->typeLabel() }}

                            </td>

                            <td class="fw-semibold">

                                ৳{{ number_format($dues->amount, 2) }}

                            </td>

                            <td>

                                {{ $dues->charge?->due_date?->format('d M Y') }}

                            </td>

                            <td>

                                <span class="badge {{ $badgeClass }}">

                                    {{ $status }}

                                </span>

                            </td>

                            <td>

                                @if($dues->isPaid())

                                    <a href="{{ route('dues.member', $dues) }}"
                                       class="btn btn-sm btn-success">

                                        Payment History

                                    </a>

                                @elseif($dues->isPending())

                                    <a href="{{ route('dues.member', $dues) }}"
                                       class="btn btn-sm btn-outline-warning">

                                        View Status

                                    </a>

                                @else

                                    <a href="{{ route('dues.member', $dues) }}"
                                       class="btn btn-sm btn-primary">

                                        Submit Payment

                                    </a>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted py-4">

                                No club fees have been assigned to you.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($memberDues->hasPages())

            <div class="card-body">

                {{ $memberDues->links('pagination::bootstrap-5') }}

            </div>

        @endif

    </div>

</div>

@endsection
