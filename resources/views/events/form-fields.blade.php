<div class="mb-3"><label class="form-label" for="club_id">Club directory link (optional for legacy events)</label>
<select class="form-select" name="club_id" id="club_id"><option value="">Use the club name below</option>
@foreach (\App\Models\Club::query()->whereIn('id', auth()->user()->managedClubIds())->orderBy('name')->get() as $club)
<option value="{{ $club->id }}" @selected(old('club_id', $event->club_id ?? null) == $club->id)>{{ $club->name }}</option>
@endforeach</select><x-field-error name="club_id" /></div>
@php($event = $event ?? null)
<fieldset class="cp-fieldset">
    <legend>Basics</legend>
    <p class="cp-legend-hint">Who is running the event and what it is called.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="club_name">Club name</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('club_name')]) id="club_name" name="club_name" value="{{ old('club_name', $event?->club_name) }}" required maxlength="255" @error('club_name') aria-invalid="true" aria-describedby="club_name-error" @enderror>
            <x-field-error name="club_name" />
        </div>
        <div class="col-md-6">
            <label class="form-label" for="title">Event title</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('title')]) id="title" name="title" value="{{ old('title', $event?->title) }}" required maxlength="255" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
            <x-field-error name="title" />
        </div>
    </div>
</fieldset>

<fieldset class="cp-fieldset">
    <legend>Details</legend>
    <p class="cp-legend-hint">Reviewers use these to decide whether to approve the proposal.</p>
    <div class="mb-3">
        <label class="form-label" for="description">Description</label>
        <textarea @class(['form-control', 'is-invalid' => $errors->has('description')]) id="description" name="description" rows="4" required @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $event?->description) }}</textarea>
        <x-field-error name="description" />
    </div>
    <div class="mb-3">
        <label class="form-label" for="objectives">Objectives</label>
        <textarea @class(['form-control', 'is-invalid' => $errors->has('objectives')]) id="objectives" name="objectives" rows="3" required @error('objectives') aria-invalid="true" aria-describedby="objectives-error" @enderror>{{ old('objectives', $event?->objectives) }}</textarea>
        <x-field-error name="objectives" />
    </div>
    <div>
        <label class="form-label" for="requirements">Requirements <span class="cp-optional">(optional)</span></label>
        <textarea @class(['form-control', 'is-invalid' => $errors->has('requirements')]) id="requirements" name="requirements" rows="3" aria-describedby="requirements-help" @error('requirements') aria-invalid="true" @enderror>{{ old('requirements', $event?->requirements) }}</textarea>
        <div class="form-text" id="requirements-help">Equipment, catering, accessibility or anything else you will need.</div>
        <x-field-error name="requirements" />
    </div>
</fieldset>

<fieldset class="cp-fieldset">
    <legend>Schedule</legend>
    <p class="cp-legend-hint">The time you would like to hold the event.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="starts_at">Proposed start</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('starts_at')]) id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}" required @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror>
            <x-field-error name="starts_at" />
        </div>
        <div class="col-md-6">
            <label class="form-label" for="ends_at">Proposed end</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('ends_at')]) id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}" required @error('ends_at') aria-invalid="true" aria-describedby="ends_at-error" @enderror>
            <x-field-error name="ends_at" />
        </div>
    </div>
</fieldset>
