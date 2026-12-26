@php($session = $session ?? null)

<fieldset class="cp-fieldset">
    <legend>Session</legend>
    <p class="cp-legend-hint">What attendees will see on the agenda.</p>
    <div class="mb-3">
        <label class="form-label" for="title">Session title</label>
        <input @class(['form-control', 'is-invalid' => $errors->has('title')]) type="text" name="title" id="title" required
               value="{{ old('title', $session->title ?? '') }}" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
        <x-field-error name="title" />
    </div>
    <div>
        <label class="form-label" for="description">Description <span class="cp-optional">(optional)</span></label>
        <textarea @class(['form-control', 'is-invalid' => $errors->has('description')]) name="description" id="description" rows="3" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $session->description ?? '') }}</textarea>
        <x-field-error name="description" />
    </div>
</fieldset>

<fieldset class="cp-fieldset">
    <legend>Time &amp; place</legend>
    <p class="cp-legend-hint">Sessions must fall within the event’s time.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="starts_at">Starts at</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('starts_at')]) type="datetime-local" name="starts_at" id="starts_at" required
                   value="{{ old('starts_at', $session?->starts_at?->format('Y-m-d\TH:i') ?? $event->starts_at?->format('Y-m-d\TH:i') ?? '') }}" @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror>
            <x-field-error name="starts_at" />
        </div>
        <div class="col-md-6">
            <label class="form-label" for="ends_at">Ends at</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('ends_at')]) type="datetime-local" name="ends_at" id="ends_at" required
                   value="{{ old('ends_at', $session?->ends_at?->format('Y-m-d\TH:i') ?? '') }}" @error('ends_at') aria-invalid="true" aria-describedby="ends_at-error" @enderror>
            <x-field-error name="ends_at" />
        </div>
        <div class="col-12">
            <label class="form-label" for="room">Room or track <span class="cp-optional">(optional)</span></label>
            <input @class(['form-control', 'is-invalid' => $errors->has('room')]) type="text" name="room" id="room"
                   value="{{ old('room', $session->room ?? '') }}" placeholder="Leave empty for the main room" aria-describedby="room-help" @error('room') aria-invalid="true" @enderror>
            <div class="form-text" id="room-help">Two sessions in the same room may not overlap.</div>
            <x-field-error name="room" />
        </div>
    </div>
</fieldset>

<fieldset class="cp-fieldset">
    <legend>Speaker</legend>
    <p class="cp-legend-hint">Pick someone already on file, or add a new speaker by name.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="speaker_id">Speaker on file</label>
            <select @class(['form-select', 'is-invalid' => $errors->has('speaker_id')]) name="speaker_id" id="speaker_id" @error('speaker_id') aria-invalid="true" aria-describedby="speaker_id-error" @enderror>
                <option value="">No speaker</option>
                @foreach ($speakers as $speaker)
                    <option value="{{ $speaker->id }}"
                        @selected((int) old('speaker_id', $session->speaker_id ?? 0) === $speaker->id)>
                        {{ $speaker->name }}
                    </option>
                @endforeach
            </select>
            <x-field-error name="speaker_id" />
        </div>
        <div class="col-md-6">
            <label class="form-label" for="speaker_name">Or add a new speaker</label>
            <input @class(['form-control', 'is-invalid' => $errors->has('speaker_name')]) type="text" name="speaker_name" id="speaker_name" value="{{ old('speaker_name') }}" aria-describedby="speaker_name-help" @error('speaker_name') aria-invalid="true" @enderror>
            <div class="form-text" id="speaker_name-help">Takes priority over the list above.</div>
            <x-field-error name="speaker_name" />
        </div>
    </div>
</fieldset>
