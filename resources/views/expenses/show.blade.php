@extends('layouts.app')

@section('title', 'Expense claim · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('expenses.index') }}"><x-icon name="arrow-left" size="14" />Expense claims</a>
    <x-page-header :eyebrow="$claim->event?->title ?? 'Deleted event'" :title="$claim->description">
        Submitted by {{ $claim->claimant?->name ?? 'Former user' }} on {{ $claim->created_at->format('M j, Y') }}
        <x-slot:actions>
            <x-status.expense :status="$claim->status" size="lg" />
        </x-slot:actions>
    </x-page-header>

    <section class="card card-body mb-4">
        <dl class="row mb-0">
            <dt class="col-sm-4">Amount</dt>
            <dd class="col-sm-8">{{ number_format((float) $claim->amount, 2) }}</dd>
            <dt class="col-sm-4">Date of expense</dt>
            <dd class="col-sm-8">{{ $claim->expense_date?->format('M j, Y') }}</dd>
            <dt class="col-sm-4">Receipt reference</dt>
            <dd class="col-sm-8">{{ $claim->receipt_reference ?: '—' }}</dd>
            @if ($claim->reviewed_at)
                <dt class="col-sm-4">Reviewed by</dt>
                <dd class="col-sm-8">{{ $claim->reviewer?->name ?? 'Former user' }} · {{ $claim->reviewed_at->format('M j, Y H:i') }}</dd>
                <dt class="col-sm-4">Review comment</dt>
                <dd class="col-sm-8">{{ $claim->review_comment ?: '—' }}</dd>
            @endif
            @if ($claim->reimbursement)
                <dt class="col-sm-4">Reimbursed</dt>
                <dd class="col-sm-8">{{ number_format((float) $claim->reimbursement->amount, 2) }} by {{ str($claim->reimbursement->method)->replace('_', ' ')->title() }} · {{ $claim->reimbursement->paid_at?->format('M j, Y H:i') }}</dd>
                <dt class="col-sm-4">Payment reference</dt>
                <dd class="col-sm-8">{{ $claim->reimbursement->reference ?: '—' }}</dd>
                <dt class="col-sm-4">Paid by</dt>
                <dd class="col-sm-8">{{ $claim->reimbursement->payer?->name ?? 'Former user' }}</dd>
            @endif
        </dl>
    </section>

    @if ($claim->status === \App\Models\ExpenseClaim::STATUS_PENDING)
        @can('review', $claim)
            <form class="card card-body cp-form-card mb-4" method="POST" action="{{ route('expenses.review', $claim) }}">
                @csrf
                <fieldset class="cp-fieldset">
                    <legend>Review this claim</legend>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="decision" id="decision-approved" value="approved" @checked(old('decision', 'approved') === 'approved')>
                            <label class="form-check-label" for="decision-approved">Approve</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="decision" id="decision-rejected" value="rejected" @checked(old('decision') === 'rejected')>
                            <label class="form-check-label" for="decision-rejected">Reject</label>
                        </div>
                        <x-field-error name="decision" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="review_comment">Comment <span class="cp-optional">(required when rejecting)</span></label>
                        <textarea @class(['form-control', 'is-invalid' => $errors->has('review_comment')]) id="review_comment" name="review_comment" rows="3">{{ old('review_comment') }}</textarea>
                        <x-field-error name="review_comment" />
                    </div>
                </fieldset>
                <div class="cp-form-actions">
                    <button class="btn btn-primary">Record decision</button>
                </div>
            </form>
        @endcan
    @endif

    @if ($claim->status === \App\Models\ExpenseClaim::STATUS_APPROVED)
        @can('reimburse', $claim)
            <form class="card card-body cp-form-card mb-4" method="POST" action="{{ route('expenses.reimburse', $claim) }}"> data-confirm="Mark this claim as reimbursed? This can't be undone.">
                @csrf
                <fieldset class="cp-fieldset">
                    <legend>Mark as reimbursed</legend>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="method">Payment method</label>
                            <select @class(['form-select', 'is-invalid' => $errors->has('method')]) id="method" name="method" required>
                                <option value="">Choose a payment method</option> 
                                <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                                <option value="bank_transfer" @selected(old('method') === 'bank_transfer')>Bank transfer</option>
                                <option value="other" @selected(old('method') === 'other')>Other</option>
                            </select>
                            <x-field-error name="method" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="reference">Payment reference <span class="cp-optional">(optional)</span></label>
                            <input @class(['form-control', 'is-invalid' => $errors->has('reference')]) id="reference" name="reference" value="{{ old('reference') }}" maxlength="255">
                            <x-field-error name="reference" />
                        </div>
                    </div>
                </fieldset>
                <div class="cp-form-actions">
                    <button class="btn btn-primary">Mark as reimbursed</button>
                </div>
            </form>
        @endcan
    @endif
    @if ($claim->receipt_path)<p><a href="{{ route('expenses.receipt', $claim) }}">Download supporting receipt</a></p>@endif
    <p class="text-muted">Reimbursement records document a manual payment; ClubPilot does not transfer funds.</p>
<section class="card card-body my-3"><h2 class="h5">Event expense comparison</h2><dl class="row">
@foreach ($comparison as $metric => $value)<dt class="col-sm-6">{{ str($metric)->replace('_', ' ')->title() }}</dt><dd class="col-sm-6">{{ $value === null ? 'No approved budget' : number_format((float) $value, 2) }}</dd>@endforeach
</dl></section>
@endsection