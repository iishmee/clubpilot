@php($session = $session ?? null)

<div class="mb-3">
    <label class="form-label" for="title">Session title</label>
    <input class="form-control" type="text" name="title" id="title" required
           value="{{ old('title', $session->title ?? '') }}">
    @error('title')<div class="text-danger">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label" for="description">Description</label>
    <textarea class="form-control" name="description" id="description" rows="3">{{ old('description', $session->description ?? '') }}</textarea>
    @error('description')<div class="text-danger">{{ $message }}</div>@enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="starts_at">Starts at</label>
        <input class="form-control" type="datetime-local" name="starts_at" id="starts_at" required
               value="{{ old('starts_at', $session?->starts_at?->format('Y-m-d\TH:i') ?? $event->starts_at?->format('Y-m-d\TH:i') ?? '') }}">
        @error('starts_at')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="ends_at">Ends at</label>
        <input class="form-control" type="datetime-local" name="ends_at" id="ends_at" required
               value="{{ old('ends_at', $session?->ends_at?->format('Y-m-d\TH:i') ?? '') }}">
        @error('ends_at')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label" for="room">Room or track</label>
    <input class="form-control" type="text" name="room" id="room"
           value="{{ old('room', $session->room ?? '') }}" placeholder="Leave empty for the main room">
    <div class="form-text">Two sessions in the same room may not overlap.</div>
    @error('room')<div class="text-danger">{{ $message }}</div>@enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="speaker_id">Speaker on file</label>
        <select class="form-select" name="speaker_id" id="speaker_id">
            <option value="">No speaker</option>
            @foreach ($speakers as $speaker)
                <option value="{{ $speaker->id }}"
                    @selected((int) old('speaker_id', $session->speaker_id ?? 0) === $speaker->id)>
                    {{ $speaker->name }}
                </option>
            @endforeach
        </select>
        @error('speaker_id')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="speaker_name">Or add a new speaker</label>
        <input class="form-control" type="text" name="speaker_name" id="speaker_name" value="{{ old('speaker_name') }}">
        <div class="form-text">Takes priority over the list above.</div>
        @error('speaker_name')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>
