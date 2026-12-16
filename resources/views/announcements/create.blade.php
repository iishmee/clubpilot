@extends('layouts.app')

@section('title', 'New announcement · ClubPilot')

@section('content')
    <a class="cp-back-link" href="{{ route('announcements.index') }}"><x-icon name="arrow-left" size="14" />Announcements</a>
    <x-page-header title="New announcement">
        Everyone in the chosen audience gets a notification.
    </x-page-header>

    <form class="card card-body cp-form-card" method="POST" action="{{ route('announcements.store') }}">
        @csrf
        <fieldset class="cp-fieldset">
            <legend>Message</legend>
            <div class="mb-3">
                <label class="form-label" for="title">Title</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('title')]) id="title" name="title" value="{{ old('title') }}" required maxlength="150" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                <x-field-error name="title" />
            </div>
            <div class="mb-3">
                <label class="form-label" for="body">Message</label>
                <textarea @class(['form-control', 'is-invalid' => $errors->has('body')]) id="body" name="body" rows="6" required @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body') }}</textarea>
                <x-field-error name="body" />
            </div>
        </fieldset>
        <fieldset class="cp-fieldset">
            <legend>Delivery</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="audience">Audience</label>
                    <select @class(['form-select', 'is-invalid' => $errors->has('audience')]) id="audience" name="audience" required>
                        <option value="all" @selected(old('audience', 'all') === 'all')>Everyone</option>
                        <option value="organizers" @selected(old('audience') === 'organizers')>Organizers only</option>
                        <option value="members" @selected(old('audience') === 'members')>Members only</option>
                    </select>
                    <x-field-error name="audience" />
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="club_name">Club name <span class="cp-optional">(optional)</span></label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('club_name')]) id="club_name" name="club_name" value="{{ old('club_name') }}" maxlength="255">
                    <x-field-error name="club_name" />
                </div>
            </div>
        </fieldset>
        <div class="cp-form-actions">
            <button class="btn btn-primary">Post announcement</button>
            <a class="btn btn-outline-secondary" href="{{ route('announcements.index') }}">Cancel</a>
        </div>
    </form>
@endsection