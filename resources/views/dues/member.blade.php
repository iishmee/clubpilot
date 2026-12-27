@extends('layouts.app')

@section('title', 'Member Payment Details · ClubPilot')

@section('content')

<div class="container py-4">

    @php

        $status = $memberDues->displayStatus();

        $badgeClass = match($status) {
            'Paid' => 'bg-success',
            'Pending Verification' => 'bg-warning text-dark',
            'Overdue' => 'bg-danger',
            default => 'bg-secondary',
        };

    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>

            <h2 class="mb-1">Payment Details</h2>

            <p class="text-muted mb-0">

                {{ $memberDues->charge?->title }}

            </p>

        </div>

        @if($user->canManageDues($memberDues->charge->club_id))

            <a href="{{ route('dues.show', $memberDues->dues_charge_id) }}"
               class="btn btn-outline-secondary">

                Back to Fee Details

            </a>

        @else

            <a href="{{ route('dues.index') }}"
               class="btn btn-outline-secondary">

                Back to My Dues

            </a>

        @endif

    </div>

    @if(session('success'))

        <div class="alert alert-success">

            {{ session('success') }}

        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header d-flex justify-content-between align-items-center">

            <h5 class="mb-0">Assigned Fee Information</h5>

            <span class="badge {{ $badgeClass }}">

                {{ $status }}

            </span>

        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-6">

                    <strong>Student Name</strong>

                    <p>

                        {{ $memberDues->membership?->user?->name }}

                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Student ID</strong>

                    <p>

                        {{ $memberDues->membership?->user?->student_id
                            ?? $memberDues->membership?->student_id
                            ?? 'N/A' }}

                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Email</strong>

                    <p>

                        {{ $memberDues->membership?->user?->email }}

                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Club Name</strong>

                    <p>

                        {{ $memberDues->charge?->club?->name }}

                    </p>

                </div>

                <div class="col-md-6">

                    <strong>Fee Title</strong>

                    <p>{{ $memberDues->charge?->title }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Fee Type</strong>

                    <p>{{ $memberDues->charge?->typeLabel() }}</p>

                </div>

                <div class="col-md-6">

                    <strong>Amount Payable</strong>

                    <h3 class="text-primary">

                        ৳{{ number_format($memberDues->amount, 2) }}

                    </h3>

                </div>

                <div class="col-md-6">

                    <strong>Payment Deadline</strong>

                    <p>

                        {{ $memberDues->charge?->due_date?->format('d M Y') }}

                    </p>

                </div>

                @if($memberDues->isPaid())

                    <div class="col-md-6">

                        <strong>Payment Approved On</strong>

                        <p>

                            {{ $memberDues->paid_at?->format('d M Y, h:i A') }}

                        </p>

                    </div>

                @endif

            </div>

        </div>

    </div>

    @if($memberDues->isPaid())

        <div class="alert alert-success">

            This fee has been paid and verified by the administrator.

        </div>

    @elseif($memberDues->isPending())

        <div class="alert alert-warning">

            Your payment is waiting for administrator verification.

        </div>

    @elseif($memberDues->isOverdue())

        <div class="alert alert-danger">

            The deadline for this fee has passed.
            Payment submission is still available.

        </div>

    @endif

    @if($canPay)

        <div class="card shadow-sm mb-4">

            <div class="card-header">

                <h5 class="mb-0">Submit Payment Information</h5>

            </div>

            <div class="card-body">

                <div class="alert alert-info">

                    This form records payment information for
                    administrator verification. It does not process
                    an online payment.

                </div>

                <form method="POST"
                      action="{{ route('dues.payments.store', $memberDues) }}">

                    @csrf

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label fw-semibold">

                                Payment Amount

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">৳</span>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $memberDues->amount }}"
                                       readonly>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <label for="method"
                                   class="form-label fw-semibold">

                                Payment Method

                            </label>

                            <select name="method"
                                    id="method"
                                    class="form-select"
                                    required>

                                <option value="">

                                    Select payment method

                                </option>

                                @foreach($paymentMethods as $value => $label)

                                    <option value="{{ $value }}"
                                        @selected(old('method') === $value)>

                                        {{ $label }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div class="col-md-6"
                             id="reference-container">

                            <label for="transaction_reference"
                                   class="form-label fw-semibold">

                                Transaction Reference

                            </label>

                            <input type="text"
                                   name="transaction_reference"
                                   id="transaction_reference"
                                   class="form-control"
                                   maxlength="100"
                                   value="{{ old('transaction_reference') }}"
                                   placeholder="Enter transaction ID">

                            <small class="text-muted">

                                Required for electronic payments.

                            </small>

                        </div>

                        <div class="col-md-6">

                            <label for="payment_date"
                                   class="form-label fw-semibold">

                                Payment Date

                            </label>

                            <input type="date"
                                   name="payment_date"
                                   id="payment_date"
                                   class="form-control"
                                   value="{{ old('payment_date', today()->format('Y-m-d')) }}"
                                   max="{{ today()->format('Y-m-d') }}"
                                   required>

                        </div>

                        <div class="col-12">

                            <label for="payment_note"
                                   class="form-label fw-semibold">

                                Additional Information (Optional)

                            </label>

                            <textarea name="payment_note"
                                      id="payment_note"
                                      class="form-control"
                                      rows="3"
                                      maxlength="1000"
                                      placeholder="Provide information that helps verify your payment.">{{ old('payment_note') }}</textarea>

                        </div>

                        <div class="col-12">

                            <button type="submit"
                                    class="btn btn-success"
                                    onclick="return confirm('Submit payment information for verification?')">

                                Submit Payment

                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    @endif

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <h5 class="mb-0">Payment History</h5>

        </div>

        <div class="card-body">

            @forelse($payments as $payment)

                @php

                    $paymentBadge = match($payment->status) {
                        'approved' => 'bg-success',
                        'rejected' => 'bg-danger',
                        default => 'bg-warning text-dark',
                    };

                @endphp

                <div class="border rounded p-3 mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h6 class="mb-0">

                            Payment #{{ $payment->id }}

                        </h6>

                        <span class="badge {{ $paymentBadge }}">

                            {{ ucfirst($payment->status) }}

                        </span>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <strong>Amount</strong>

                            <p>

                                ৳{{ number_format($payment->amount, 2) }}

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

                            <strong>Submitted By</strong>

                            <p>

                                {{ $payment->submittedBy?->name }}

                            </p>

                        </div>

                        <div class="col-md-6">

                            <strong>Submitted At</strong>

                            <p>

                                {{ $payment->submitted_at?->format('d M Y, h:i A') }}

                            </p>

                        </div>

                        <div class="col-12">

                            <strong>Payment Information</strong>

                            <p>

                                {{ $payment->payment_note ?: 'Not provided' }}

                            </p>

                        </div>

                        @if($payment->reviewed_at)

                            <div class="col-md-6">

                                <strong>Reviewed By</strong>

                                <p>

                                    {{ $payment->reviewedBy?->name ?? 'Unavailable' }}

                                </p>

                            </div>

                            <div class="col-md-6">

                                <strong>Reviewed At</strong>

                                <p>

                                    {{ $payment->reviewed_at->format('d M Y, h:i A') }}

                                </p>

                            </div>

                            <div class="col-12">

                                <strong>Review Note</strong>

                                <p>

                                    {{ $payment->review_note ?: 'No additional note.' }}

                                </p>

                            </div>

                        @endif

                    </div>

                    @if($payment->isApproved())

                        <a href="{{ route('dues.receipt', $payment) }}"
                           class="btn btn-success">

                            View Payment Receipt

                        </a>

                    @endif

                    @if($user->canManageDues($memberDues->charge->club_id) && $payment->isPending())

                        <hr>

                        <h6>Manual Payment Verification</h6>

                        <div class="alert alert-warning">

                            Verify the actual payment against the
                            club's payment records before approval.

                        </div>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <form method="POST"
                                      action="{{ route('dues.payments.approve', $payment) }}">

                                    @csrf

                                    <label class="form-label">

                                        Approval Note (Optional)

                                    </label>

                                    <textarea name="review_note"
                                              class="form-control mb-2"
                                              rows="3"
                                              maxlength="1000"
                                              placeholder="Enter verification details"></textarea>

                                    <button type="submit"
                                            class="btn btn-success"
                                            onclick="return confirm('Approve this payment?')">

                                        Approve Payment

                                    </button>

                                </form>

                            </div>

                            <div class="col-md-6">

                                <form method="POST"
                                      action="{{ route('dues.payments.reject', $payment) }}">

                                    @csrf

                                    <label class="form-label">

                                        Rejection Reason

                                    </label>

                                    <textarea name="review_note"
                                              class="form-control mb-2"
                                              rows="3"
                                              maxlength="1000"
                                              placeholder="Explain why the payment is rejected"
                                              required></textarea>

                                    <button type="submit"
                                            class="btn btn-danger"
                                            onclick="return confirm('Reject this payment?')">

                                        Reject Payment

                                    </button>

                                </form>

                            </div>

                        </div>

                    @endif

                </div>

            @empty

                <div class="alert alert-light border mb-0">

                    No payments have been submitted for this fee.

                </div>

            @endforelse

        </div>

    </div>

</div>

@endsection

@push('scripts')

<script>

    const paymentMethod = document.getElementById('method');

    const referenceInput = document.getElementById('transaction_reference');

    const referenceContainer = document.getElementById('reference-container');

    function updatePaymentReference() {

        if (!paymentMethod || !referenceInput || !referenceContainer) {
            return;
        }

        const isCash = paymentMethod.value === 'cash';

        referenceContainer.style.display = isCash ? 'none' : '';

        referenceInput.required = paymentMethod.value !== '' && !isCash;

        if (isCash) {
            referenceInput.value = '';
        }
    }

    if (paymentMethod) {

        paymentMethod.addEventListener(
            'change',
            updatePaymentReference
        );

        updatePaymentReference();
    }

</script>

@endpush
