@extends('layouts.app')

@section('title', 'Add venue · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('venues.index') }}"><x-icon name="arrow-left" size="14" />Venues</a>
    <x-page-header title="Add venue">
        Organizers can request this venue for approved events once it is available.
    </x-page-header>
    <form class="card card-body cp-form-card" method="POST" action="{{ route('venues.store') }}">
        @csrf
        <fieldset class="cp-fieldset">
            <legend>Venue details</legend>
            <p class="cp-legend-hint">How organizers will recognise and find this space.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Venue name</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="name" name="name" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Main Hall" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="location">Location</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('location')]) id="location" name="location" value="{{ old('location') }}" required maxlength="255" placeholder="Building, floor or room" @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                    <x-field-error name="location" />
                </div>
            </div>
        </fieldset>
        <fieldset class="cp-fieldset">
            <legend>Capacity &amp; availability</legend>
            <p class="cp-legend-hint">Unavailable venues are hidden from new venue requests.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="capacity">Capacity</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('capacity')]) id="capacity" name="capacity" type="number" min="1" value="{{ old('capacity') }}" required inputmode="numeric" @error('capacity') aria-invalid="true" aria-describedby="capacity-error" @enderror>
                    <x-field-error name="capacity" />
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="availability_status">Availability</label>
                    <select @class(['form-select', 'is-invalid' => $errors->has('availability_status')]) name="availability_status" id="availability_status" required>
                        <option value="available" @selected(old('availability_status', 'available') === 'available')>Available</option>
                        <option value="unavailable" @selected(old('availability_status') === 'unavailable')>Unavailable</option>
                    </select>
                    <x-field-error name="availability_status" />
                </div>
            </div>
        </fieldset>
        <div class="cp-form-actions">
            <button class="btn btn-primary">Save venue</button>
            <a class="btn btn-outline-secondary" href="{{ route('venues.index') }}">Cancel</a>
        </div>
    </form>
@endsection
