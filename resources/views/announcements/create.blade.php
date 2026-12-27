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
                        <option value="officers">Club officers</option>
                        <option value="volunteers">Event volunteers</option>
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
        <div class="row g-3 mb-3">
            <div class="col-md-4"><label class="form-label" for="club_id">Club audience (optional)</label>
                <select class="form-select" id="club_id" name="club_id"><option value="">All permitted recipients</option>
                    @foreach (\App\Models\Club::query()->when(! auth()->user()->isAdmin(), fn ($q) => $q->whereIn('id', auth()->user()->managedClubIds()))->orderBy('name')->get() as $club)
                        <option value="{{ $club->id }}">{{ $club->name }}</option>
                    @endforeach
                </select><x-field-error name="club_id" /></div>
            <div class="col-md-4"><label class="form-label" for="event_id">Volunteer event</label>
                <select class="form-select" id="event_id" name="event_id"><option value="">Choose an event</option>
                    @foreach (\App\Models\Event::query()->when(! auth()->user()->isAdmin(), fn ($q) => $q->where('organizer_id', auth()->id()))->orderBy('title')->get() as $event)
                        <option value="{{ $event->id }}">{{ $event->title }}</option>
                    @endforeach
                </select><x-field-error name="event_id" /></div>
            <div class="col-md-4"><label class="form-label" for="publish_at">Schedule publication (optional)</label>
                <input class="form-control" type="datetime-local" id="publish_at" name="publish_at" value="{{ old('publish_at') }}"><x-field-error name="publish_at" /></div>
        </div>
        <div class="cp-form-actions">
            <button class="btn btn-primary">Post announcement</button>
            <a class="btn btn-outline-secondary" href="{{ route('announcements.index') }}">Cancel</a>
        </div>
    </form>
@endsection