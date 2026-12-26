<?php

namespace App\Http\Controllers;

use App\Models\AgendaSession;
use App\Models\Event;
use App\Models\Speaker;
use App\Services\AgendaService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * F08 — Event session and agenda scheduling.
 */
class AgendaController extends Controller
{
    public function index(Event $event): View
    {
        Gate::authorize('viewEventAgenda', [AgendaSession::class, $event]);

        $event->load(['organizer', 'agendaSessions.speaker']);

        return view('agenda.index', compact('event'));
    }

    public function create(Event $event): View
    {
        Gate::authorize('create', [AgendaSession::class, $event]);

        return view('agenda.create', [
            'event' => $event,
            'speakers' => $this->speakerOptions(),
        ]);
    }

    public function store(Request $request, Event $event, AgendaService $agenda): RedirectResponse
    {
        Gate::authorize('create', [AgendaSession::class, $event]);

        $data = $this->validatedSession($request);
        $agenda->schedule($event, $request->user(), [
            ...$data,
            'speaker_id' => $this->resolveSpeakerId($data),
        ]);

        return redirect()->route('agenda.index', $event)->with('status', 'Session added to the agenda.');
    }

    public function edit(AgendaSession $agendaSession): View
    {
        Gate::authorize('update', $agendaSession);

        $agendaSession->load('event');

        return view('agenda.edit', [
            'session' => $agendaSession,
            'event' => $agendaSession->event,
            'speakers' => $this->speakerOptions(),
        ]);
    }

    public function update(Request $request, AgendaSession $agendaSession, AgendaService $agenda): RedirectResponse
    {
        Gate::authorize('update', $agendaSession);

        $data = $this->validatedSession($request);
        $agenda->reschedule($agendaSession, $request->user(), [
            ...$data,
            'speaker_id' => $this->resolveSpeakerId($data),
        ]);

        return redirect()
            ->route('agenda.index', $agendaSession->event_id)
            ->with('status', 'Session rescheduled.');
    }

    public function destroy(Request $request, AgendaSession $agendaSession, AgendaService $agenda): RedirectResponse
    {
        Gate::authorize('delete', $agendaSession);

        $eventId = $agendaSession->event_id;
        $agenda->remove($agendaSession, $request->user());

        return redirect()->route('agenda.index', $eventId)->with('status', 'Session removed from the agenda.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedSession(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'room' => ['nullable', 'string', 'max:255'],
            'speaker_id' => ['nullable', 'integer', 'exists:speakers,id'],
            'speaker_name' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);
    }

    /**
     * The form either picks a speaker already on file or names a new one.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveSpeakerId(array $data): ?int
    {
        $name = isset($data['speaker_name']) ? trim((string) $data['speaker_name']) : '';

        if ($name !== '') {
            return Speaker::query()->firstOrCreate(['name' => $name])->id;
        }

        return isset($data['speaker_id']) ? (int) $data['speaker_id'] : null;
    }

    /**
     * @return Collection<int, Speaker>
     */
    private function speakerOptions()
    {
        return Speaker::query()->whereNotNull('name')->orderBy('name')->get();
    }
}
