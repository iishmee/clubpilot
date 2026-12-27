@extends('layouts.app')

@section('title', 'New expense claim · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('expenses.index') }}"><x-icon name="arrow-left" size="14" />Expense claims</a>
    <x-page-header title="New expense claim">
        Claim money you spent on one of your approved events.
    </x-page-header>

    @if ($events->isEmpty())
        <x-empty-state icon="calendar" title="No approved events yet">
            You can claim expenses once one of your event proposals has been approved.
        </x-empty-state>
    @else
        <form class="card card-body cp-form-card" method="POST" enctype="multipart/form-data" action="{{ route('expenses.store') }}">
            @csrf
        <div class="mb-3"><label class="form-label" for="receipt">Supporting receipt (PDF or image, up to 5 MB)</label>
        <input class="form-control" type="file" name="receipt" id="receipt" accept=".pdf,.jpg,.jpeg,.png"><x-field-error name="receipt" /></div>
            <fieldset class="cp-fieldset">
                <legend>Expense</legend>
                <div class="mb-3">
                    <label class="form-label" for="event_id">Event</label>
                    <select @class(['form-select', 'is-invalid' => $errors->has('event_id')]) id="event_id" name="event_id" required>
                        <option value="">Choose an event</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected((int) old('event_id') === $event->id)>{{ $event->title }}{{ $event->club_name ? ' · '.$event->club_name : '' }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="event_id" />
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">What was it for?</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('description')]) id="description" name="description" value="{{ old('description') }}" required maxlength="255" placeholder="e.g. Banner printing">
                    <x-field-error name="description" />
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="amount">Amount</label>
                        <input @class(['form-control', 'is-invalid' => $errors->has('amount')]) id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required>
                        <x-field-error name="amount" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="expense_date">Date of expense</label>
                        <input @class(['form-control', 'is-invalid' => $errors->has('expense_date')]) id="expense_date" name="expense_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('expense_date') }}" required>
                        <x-field-error name="expense_date" />
                    </div>
                </div>
            </fieldset>
            <fieldset class="cp-fieldset">
                <legend>Receipt</legend>
                <div class="mb-3">
                    <label class="form-label" for="receipt_reference">Receipt or invoice number <span class="cp-optional">(optional)</span></label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('receipt_reference')]) id="receipt_reference" name="receipt_reference" value="{{ old('receipt_reference') }}" maxlength="255">
                    <x-field-error name="receipt_reference" />
                </div>
            </fieldset>
            <div class="cp-form-actions">
                <button class="btn btn-primary">Submit claim</button>
                <a class="btn btn-outline-secondary" href="{{ route('expenses.index') }}">Cancel</a>
            </div>
        </form>
    @endif
@endsection