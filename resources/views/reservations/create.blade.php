@extends('layouts.app')

@section('title', 'Request a venue · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('events.show', $event) }}"><x-icon name="arrow-left" size="14" />{{ $event->title }}</a>
    <x-page-header title="Request Venue">
        For <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
    </x-page-header>
    @if ($venues->isEmpty())
        <x-empty-state icon="building" title="No venues available">
            No venues are currently available. Contact an administrator.
            <x-slot:actions>
                <a class="btn btn-outline-secondary" href="{{ route('events.show', $event) }}">Back to event</a>
            </x-slot:actions>
        </x-empty-state>
    @else
        <form class="card card-body cp-form-card" method="POST" action="{{ route('events.reservations.store', $event) }}">
            @csrf
            <fieldset class="cp-fieldset">
                <legend>Venue</legend>
                <p class="cp-legend-hint">Only venues marked available are listed.</p>
                <label class="form-label" for="venue_id">Venue</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('venue_id')]) name="venue_id" id="venue_id" required @error('venue_id') aria-invalid="true" aria-describedby="venue_id-error" @enderror>
                    @foreach ($venues as $venue)
                        <option value="{{ $venue->id }}" @selected(old('venue_id') == $venue->id)>{{ $venue->name }} · {{ $venue->location }} · capacity {{ $venue->capacity }}</option>
                    @endforeach
                </select>
                <x-field-error name="venue_id" />
            </fieldset>
            <fieldset class="cp-fieldset">
                <legend>Time</legend>
                <p class="cp-legend-hint">Defaults to your event’s proposed time.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="starts_at">Requested start</label>
                        <input @class(['form-control', 'is-invalid' => $errors->has('starts_at')]) id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror>
                        <x-field-error name="starts_at" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ends_at">Requested end</label>
                        <input @class(['form-control', 'is-invalid' => $errors->has('ends_at')]) id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $event->ends_at->format('Y-m-d\TH:i')) }}" required @error('ends_at') aria-invalid="true" aria-describedby="ends_at-error" @enderror>
                        <x-field-error name="ends_at" />
                    </div>
                </div>
            </fieldset>
            <div class="cp-callout mt-4"><x-icon name="info" /><p class="mb-0">This is a request, not a confirmed booking. A venue is assigned only after University Administrator approval. Competing requests may be submitted for the same time slot.</p></div>
            <div class="cp-form-actions">
                <button class="btn btn-primary"><x-icon name="send" />Submit Venue Request</button>
                <a class="btn btn-outline-secondary" href="{{ route('events.show', $event) }}">Cancel</a>
            </div>
        </form>
    @endif
@endsection
