@extends('layouts.app')

@section('title', 'Club Fee Details · ClubPilot')

@section('content')

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="mb-1">{{ $charge->title }}</h2>

            <p class="text-muted mb-0">
                {{ $charge->club?->name }}
            </p>

        </div>

        <a href="{{ route('dues.index') }}"
           class="btn btn-outline-secondary">

            Back to Dues Management

        </a>

    </div>

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">Fee Information</h5>

        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">

                    <strong>Club Name</strong>

                    <p>{{ $charge->club?->name }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Fee Type</strong>

                    <p>{{ $charge->typeLabel() }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Amount Per Member</strong>

                    <p class="fw-semibold">

                        ৳{{ number_format($charge->amount, 2) }}

                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Payment Deadline</strong>

                    <p>{{ $charge->due_date->format('d M Y') }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Created By</strong>

                    <p>

                        {{ $charge->createdBy?->name ?? 'Unavailable' }}

                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Created Date</strong>

                    <p>{{ $charge->created_at->format('d M Y') }}</p>

                </div>

                <div class="col-12">

                    <strong>Description</strong>

                    <p class="mb-0">

                        {{ $charge->description ?: 'No description provided.' }}

                    </p>

                </div>

            </div>

        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6>Total Expected</h6>

                    <h3 class="text-primary">

                        ৳{{ number_format($summary['total_expected'], 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-3 col-6">

            <div class="card shadow-sm h-100">

                <div class="card-body">

                    <h6>Total Collected</h6>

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

                    <h6>Paid Members</h6>

                    <h3 class="text-success">

                        {{ $summary['paid_count'] }}
                        /
                        {{ $summary['total_fees'] }}

                    </h3>

                </div>

            </div>

        </div>

    </div>

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">Payment Progress</h5>

        </div>

        <div class="card-body">

            @php

                $percentage = $summary['total_expected'] > 0
                    ? round(
                        ($summary['total_collected'] /
                        $summary['total_expected']) * 100,
                        2
                    )
                    : 0;

            @endphp

            <div class="progress mb-3" style="height: 24px;">

                <div class="progress-bar bg-success"
                     style="width: {{ $percentage }}%">

                    {{ $percentage }}%

                </div>

            </div>

            <div class="d-flex flex-wrap gap-3">

                <span class="badge bg-success">

                    Paid: {{ $summary['paid_count'] }}

                </span>

                <span class="badge bg-warning text-dark">

                    Pending: {{ $summary['pending_count'] }}

                </span>

                <span class="badge bg-secondary">

                    Unpaid: {{ $summary['unpaid_count'] }}

                </span>

                <span class="badge bg-danger">

                    Overdue: {{ $summary['overdue_count'] }}

                </span>

            </div>

        </div>

    </div>

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">Member Payment Status</h5>

        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Student Name</th>
                        <th>Student ID</th>
                        <th>Email</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Paid Date</th>
                        <th>Action</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($members as $dues)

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

                                {{ $dues->membership?->user?->name ?? 'Unavailable' }}

                            </td>

                            <td>

                                {{ $dues->membership?->user?->student_id
                                    ?? $dues->membership?->student_id
                                    ?? 'N/A' }}

                            </td>

                            <td>

                                {{ $dues->membership?->user?->email }}

                            </td>

                            <td>

                                ৳{{ number_format($dues->amount, 2) }}

                            </td>

                            <td>

                                <span class="badge {{ $badgeClass }}">

                                    {{ $status }}

                                </span>

                            </td>

                            <td>

                                {{ $dues->paid_at?->format('d M Y') ?? '—' }}

                            </td>

                            <td>

                                <a href="{{ route('dues.member', $dues) }}"
                                   class="btn btn-sm {{ $dues->isPending() ? 'btn-warning' : 'btn-outline-primary' }}">

                                    {{ $dues->isPending()
                                        ? 'Review Payment'
                                        : 'View Details' }}

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted py-4">

                                No members have been assigned this fee.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($members->hasPages())

            <div class="card-body">

                {{ $members->links('pagination::bootstrap-5') }}

            </div>

        @endif

    </div>

</div>

@endsection
