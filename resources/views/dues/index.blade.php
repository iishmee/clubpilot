@extends('layouts.app')

@section('title', 'Dues Management · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h1 class="h2 mb-1">Club Dues Management</h1>
            <p class="text-muted mb-0">
                Manage club fees and verify member payments.
            </p>
        </div>

        <a href="{{ route('dues.create') }}"
           class="btn btn-primary">
            + Create Fee
        </a>

    </div>

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" action="{{ route('dues.index') }}">

                <div class="row g-3 align-items-end">

                    <div class="col-md-9">

                        <label class="form-label fw-semibold">
                            Select Club
                        </label>

                        <select name="club_id" class="form-select">

                            <option value="">All Clubs</option>

                            @foreach($clubs as $club)

                                <option value="{{ $club->id }}"
                                    @selected($selectedClubId == $club->id)>

                                    {{ $club->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="col-md-3">

                        <button type="submit"
                                class="btn btn-outline-primary w-100">

                            Filter

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">Total Expected</h6>

                    <h3 class="text-primary">

                        ৳{{ number_format($summary['total_expected'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">Total Collected</h6>

                    <h3 class="text-success">

                        ৳{{ number_format($summary['total_collected'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">Outstanding Dues</h6>

                    <h3 class="text-danger">

                        ৳{{ number_format($summary['total_outstanding'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6 class="text-muted">Overdue Amount</h6>

                    <h3 class="text-danger">

                        ৳{{ number_format($summary['overdue_amount'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Total Assigned Fees</h6>

                    <h2>{{ $summary['total_fees'] }}</h2>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Paid</h6>

                    <h2 class="text-success">
                        {{ $summary['paid_count'] }}
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Pending Verification</h6>

                    <h2 class="text-warning">
                        {{ $summary['pending_count'] }}
                    </h2>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm text-center h-100">

                <div class="card-body">

                    <h6>Unpaid</h6>

                    <h2 class="text-danger">
                        {{ $summary['unpaid_count'] }}
                    </h2>

                    <small class="text-muted">
                        {{ $summary['overdue_count'] }} overdue
                    </small>

                </div>

            </div>

        </div>

    </div>

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">Club Fees</h5>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Fee Title</th>
                        <th>Club</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Deadline</th>
                        <th>Assigned Members</th>
                        <th>Paid</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($charges as $charge)

                        <tr>

                            <td class="fw-semibold">
                                {{ $charge->title }}
                            </td>

                            <td>{{ $charge->club?->name }}</td>

                            <td>{{ $charge->typeLabel() }}</td>

                            <td>
                                ৳{{ number_format($charge->amount, 2) }}
                            </td>

                            <td>
                                {{ $charge->due_date->format('d M Y') }}
                            </td>

                            <td>{{ $charge->member_dues_count }}</td>

                            <td>

                                <span class="badge bg-success">

                                    {{ $charge->paid_count }} /
                                    {{ $charge->member_dues_count }}

                                </span>

                            </td>

                            <td>

                                <a href="{{ route('dues.show', $charge) }}"
                                   class="btn btn-sm btn-outline-primary">

                                    View Details

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8"
                                class="text-center text-muted py-4">

                                No club fees have been created.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($charges->hasPages())

            <div class="card-body">
                {{ $charges->links('pagination::bootstrap-5') }}
            </div>

        @endif

    </div>

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">Payments Awaiting Verification</h5>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Student</th>
                        <th>Club</th>
                        <th>Fee</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Transaction Reference</th>
                        <th>Submitted At</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($pendingPayments as $payment)

                        <tr>

                            <td class="fw-semibold">

                                {{ $payment->memberDues?->membership?->user?->name }}

                            </td>

                            <td>

                                {{ $payment->memberDues?->charge?->club?->name }}

                            </td>

                            <td>

                                {{ $payment->memberDues?->charge?->title }}

                            </td>

                            <td>

                                ৳{{ number_format($payment->amount, 2) }}

                            </td>

                            <td>{{ $payment->methodLabel() }}</td>

                            <td>

                                {{ $payment->transaction_reference ?? 'N/A' }}

                            </td>

                            <td>

                                {{ $payment->submitted_at?->format('d M Y, h:i A') }}

                            </td>

                            <td>

                                <a href="{{ route('dues.member', $payment->member_dues_id) }}"
                                   class="btn btn-sm btn-warning">

                                    Review Payment

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8"
                                class="text-center text-muted py-4">

                                No payments are waiting for verification.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($pendingPayments->hasPages())

            <div class="card-body">

                {{ $pendingPayments->links('pagination::bootstrap-5') }}

            </div>

        @endif

    </div>

    <a href="{{ route('dashboard') }}"
       class="btn btn-outline-secondary">

        Back to Dashboard

    </a>

</div>

@endsection
