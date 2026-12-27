@extends('layouts.app')

@section('title', 'Payment Receipt · ClubPilot')

@section('content')

<style>

    @media print {

        nav,
        .no-print {
            display: none !important;
        }

        body {
            background: #ffffff !important;
        }

        .receipt-card {
            box-shadow: none !important;
            border: 1px solid #dddddd !important;
        }
    }

</style>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">

        <a href="{{ route('dues.member', $payment->member_dues_id) }}"
           class="btn btn-outline-secondary">

            Back to Payment Details

        </a>

        <button type="button"
                class="btn btn-primary"
                onclick="window.print()">

            Print Receipt

        </button>

    </div>

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card receipt-card shadow-sm">

                <div class="card-body p-4 p-md-5">

                    <div class="text-center mb-4">

                        <h2 class="text-primary fw-bold">

                            ClubPilot

                        </h2>

                        <h4>Official Payment Receipt</h4>

                        <p class="text-muted mb-2">

                            {{ $payment->memberDues?->charge?->club?->name }}

                        </p>

                        <span class="badge bg-success">

                            Payment Verified

                        </span>

                    </div>

                    <hr>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">

                            <strong>Receipt Number</strong>

                            <p>{{ $payment->receiptNumber() }}</p>

                        </div>

                        <div class="col-md-6">

                            <strong>Issue Date</strong>

                            <p>

                                {{ $payment->reviewed_at?->format('d M Y') }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Student Name</strong>

                            <p>

                                {{ $payment->memberDues?->membership?->user?->name }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Student ID</strong>

                            <p>

                                {{ $payment->memberDues?->membership?->user?->student_id
                                    ?? $payment->memberDues?->membership?->student_id
                                    ?? 'N/A' }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Email</strong>

                            <p>

                                {{ $payment->memberDues?->membership?->user?->email }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Club Name</strong>

                            <p>

                                {{ $payment->memberDues?->charge?->club?->name }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Payment Method</strong>

                            <p>{{ $payment->methodLabel() }}</p>

                        </div>

                        <div class="col-md-6">

                            <strong>Transaction Reference</strong>

                            <p>

                                {{ $payment->transaction_reference ?? 'N/A' }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Payment Date</strong>

                            <p>

                                {{ $payment->payment_date?->format('d M Y') }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Verified By</strong>

                            <p>

                                {{ $payment->reviewedBy?->name ?? 'University Administrator' }}

                            </p>

                        </div>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered">

                            <thead class="table-light">

                                <tr>

                                    <th>Fee Description</th>

                                    <th class="text-end">Amount</th>

                                </tr>

                            </thead>

                            <tbody>

                                <tr>

                                    <td>

                                        {{ $payment->memberDues?->charge?->title }}

                                    </td>

                                    <td class="text-end">

                                        ৳{{ number_format($payment->amount, 2) }}

                                    </td>

                                </tr>

                            </tbody>

                            <tfoot>

                                <tr>

                                    <th>Total Paid</th>

                                    <th class="text-end text-success">

                                        ৳{{ number_format($payment->amount, 2) }}

                                    </th>

                                </tr>

                            </tfoot>

                        </table>

                    </div>

                    <div class="alert alert-success text-center mt-4">

                        <strong>Payment Successfully Verified</strong>

                    </div>

                    <hr>

                    <div class="text-center text-muted">

                        <small>

                            This receipt was generated by ClubPilot
                            after administrator verification of the
                            recorded payment.

                        </small>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection
