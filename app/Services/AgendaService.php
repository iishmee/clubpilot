<?php

namespace App\Services;

use App\Models\AgendaSession;
use App\Models\Event;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * F08 — Event session and agenda scheduling.
 *
 * An approved event is broken down into sessions (talks, workshops, breaks).
 * The agenda has to stay internally consistent, so a session must sit inside
 * the event window, two sessions may not share a room at the same time, and a
 * speaker may not be booked into two places at once.
 */
class AgendaService
{
    /**
     * @param  array{title: string, description?: ?string, room?: ?string, speaker_id?: ?int, starts_at: string, ends_at: string}  $data
     */
    public function schedule(Event $event, User $organizer, array $data): AgendaSession
    {
        return DB::transaction(function () use ($event, $organizer, $data): AgendaSession {
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);
            Gate::forUser($organizer)->authorize('create', [AgendaSession::class, $lockedEvent]);

            $startsAt = Carbon::parse($data['starts_at']);
            $endsAt = Carbon::parse($data['ends_at']);
            $room = $this->normaliseRoom($data['room'] ?? null);
            $speakerId = $data['speaker_id'] ?? null;

            $this->guardEventWindow($lockedEvent, $startsAt, $endsAt);
            $this->guardRoomIsFree($lockedEvent, $room, $startsAt, $endsAt, null);
            $this->guardSpeakerIsFree($speakerId, $startsAt, $endsAt, null);

            return AgendaSession::query()->create([
                'event_id' => $lockedEvent->id,
                'speaker_id' => $speakerId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'room' => $room,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);
        });
    }

    /**
     * @param  array{title: string, description?: ?string, room?: ?string, speaker_id?: ?int, starts_at: string, ends_at: string}  $data
     */
    public function reschedule(AgendaSession $session, User $organizer, array $data): AgendaSession
    {
        return DB::transaction(function () use ($session, $organizer, $data): AgendaSession {
            Event::query()->lockForUpdate()->findOrFail($session->event_id);
            $lockedSession = AgendaSession::query()->lockForUpdate()->findOrFail($session->id);
            Gate::forUser($organizer)->authorize('update', $lockedSession);

            $event = Event::query()->lockForUpdate()->findOrFail($lockedSession->event_id);
            $startsAt = Carbon::parse($data['starts_at']);
            $endsAt = Carbon::parse($data['ends_at']);
            $room = $this->normaliseRoom($data['room'] ?? null);
            $speakerId = $data['speaker_id'] ?? null;

            $this->guardEventWindow($event, $startsAt, $endsAt);
            $this->guardRoomIsFree($event, $room, $startsAt, $endsAt, $lockedSession->id);
            $this->guardSpeakerIsFree($speakerId, $startsAt, $endsAt, $lockedSession->id);

            $lockedSession->update([
                'speaker_id' => $speakerId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'room' => $room,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            return $lockedSession;
        });
    }

    public function remove(AgendaSession $session, User $organizer): void
    {
        Gate::forUser($organizer)->authorize('delete', $session);

        $session->delete();
    }

    /**
     * A session has to run inside the hours the administrator approved for the event.
     */
    private function guardEventWindow(Event $event, Carbon $startsAt, Carbon $endsAt): void
    {
        if ($endsAt->lte($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => 'The end must be after the start.']);
        }

        if ($event->starts_at === null || $event->ends_at === null) {
            return;
        }

        if ($startsAt->lt($event->starts_at) || $endsAt->gt($event->ends_at)) {
            throw ValidationException::withMessages([
                'starts_at' => sprintf(
                    'Sessions must run inside the approved event window (%s – %s).',
                    $event->starts_at->format('M j, Y H:i'),
                    $event->ends_at->format('M j, Y H:i'),
                ),
            ]);
        }
    }

    private function guardRoomIsFree(
        Event $event,
        ?string $room,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $ignoreSessionId,
    ): void {
        $clash = AgendaSession::query()
            ->where('event_id', $event->id)
            ->when($ignoreSessionId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreSessionId))
            ->when(
                $room === null,
                fn (Builder $query) => $query->whereNull('room'),
                fn (Builder $query) => $query->where('room', $room),
            )
            ->tap(fn (Builder $query) => $this->whereOverlaps($query, $startsAt, $endsAt))
            ->exists();

        if ($clash) {
            throw ValidationException::withMessages([
                'room' => $room === null
                    ? 'Another session in this agenda already runs at that time. Give the sessions different times or rooms.'
                    : sprintf('%s is already booked for an overlapping time in this agenda.', $room),
            ]);
        }
    }

    /**
     * A speaker cannot present in two sessions at once, even across two events.
     */
    private function guardSpeakerIsFree(
        ?int $speakerId,
        Carbon $startsAt,
        Carbon $endsAt,
        ?int $ignoreSessionId,
    ): void {
        if ($speakerId === null) {
            return;
        }

        Speaker::query()->lockForUpdate()->findOrFail($speakerId);

        $clash = AgendaSession::query()
            ->where('speaker_id', $speakerId)
            ->when($ignoreSessionId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreSessionId))
            ->tap(fn (Builder $query) => $this->whereOverlaps($query, $startsAt, $endsAt))
            ->lockForUpdate()->get(['id'])->isNotEmpty();

        if ($clash) {
            throw ValidationException::withMessages([
                'speaker_id' => 'This speaker is already presenting another session at that time.',
            ]);
        }
    }

    /**
     * Half-open comparison, matching the venue rule: a session ending at 11:00 and
     * one starting at 11:00 sit back to back rather than clashing.
     */
    private function whereOverlaps(Builder $query, Carbon $startsAt, Carbon $endsAt): void
    {
        $query->where(function (Builder $inner) use ($startsAt, $endsAt): void {
            $inner->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt);
        });
    }

    private function normaliseRoom(?string $room): ?string
    {
        $room = is_string($room) ? trim($room) : null;

        return ($room === null || $room === '') ? null : $room;
    }
}
