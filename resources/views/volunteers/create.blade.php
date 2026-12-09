@extends('layouts.app')

@section('title', 'New volunteer opportunity · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('volunteers.index') }}"><x-icon name="arrow-left" size="14" />Volunteering</a>
    <x-page-header title="New volunteer opportunity">
        For event: {{ $event->title }}
    </x-page-header>

    <form class="card card-body cp-form-card" method="POST" action="{{ route('volunteers.store', $event) }}">
        @csrf
        <fieldset class="cp-fieldset">
            <legend>Role</legend>
            <p class="cp-legend-hint">Describe what volunteers will do so members know what they are signing up for.</p>
            <div class="mb-3">
                <label class="form-label" for="title">Title</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('title')]) id="title" name="title" value="{{ old('title') }}" required placeholder="e.g. Registration desk helper" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                <x-field-error name="title" />
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Description <span class="cp-optional">(optional)</span></label>
                <textarea @class(['form-control', 'is-invalid' => $errors->has('description')]) id="description" name="description" rows="4" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                <x-field-error name="description" />
            </div>
            <div class="col-sm-6 col-md-4 px-0">
                <label class="form-label" for="slots_needed">Volunteers needed</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('slots_needed')]) type="number" min="1" id="slots_needed" name="slots_needed" value="{{ old('slots_needed', 1) }}" required inputmode="numeric" @error('slots_needed') aria-invalid="true" aria-describedby="slots_needed-error" @enderror>
                <x-field-error name="slots_needed" />
            </div>
        </fieldset>
        <div class="cp-form-actions">
            <button class="btn btn-primary">Create opportunity</button>
            <a class="btn btn-outline-secondary" href="{{ route('volunteers.index') }}">Cancel</a>
        </div>
    </form>
@endsection
