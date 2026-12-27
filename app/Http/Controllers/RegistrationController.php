<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * F09 — Event registration and automatic waitlisting.
 */
class RegistrationController extends Controller
{
    /**
     * The events an attendee can actually sign up for.
     */
    public function browse(RegistrationService $registrations): View
    {
        $events = Event::query()
            ->where('proposal_status', Event::STATUS_APPROVED)
            ->whereNotNull('title')
            ->where(function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->with(['organizer', 'reservations.venue'])
            ->orderBy('starts_at')
            ->paginate(15);

        $mine = Registration::query()
            ->where('user_id', auth()->id())
            ->whereIn('event_id', $events->pluck('id'))
            ->get()
            ->keyBy('event_id');

        return view('registrations.browse', [
            'events' => $events,
            'mine' => $mine,
            'registrations' => $registrations,
        ]);
    }

    /**
     * Everything the signed-in attendee has booked.
     */
    public function index(RegistrationService $registrations): View
    {
        Gate::authorize('viewAny', Registration::class);

        $myRegistrations = Registration::query()
            ->where('user_id', auth()->id())
            ->whereNotNull('event_id')
            ->with(['event.organizer', 'attendance'])
            ->latest('registered_at')
            ->paginate(15);

        return view('registrations.index', [
            'myRegistrations' => $myRegistrations,
            'registrations' => $registrations,
        ]);
    }

    public function store(Request $request, Event $event, RegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('create', [Registration::class, $event]);

        $registration = $registrations->register($event, $request->user());

        return redirect()->route('registrations.index')->with(
            'status',
            $registration->isConfirmed()
                ? 'Your seat is confirmed. Bring your check-in code to the event.'
                : 'This event is full, so you have been added to the waitlist automatically.',
        );
    }

    public function destroy(Request $request, Registration $registration, RegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('cancel', $registration);

        $eventId = $registration->event_id;
        $cancelledSomeoneElse = $request->user()->id !== $registration->user_id;

        $registrations->cancel($registration, $request->user());

        $redirect = $cancelledSomeoneElse && $eventId !== null
            ? redirect()->route('registrations.roster', $eventId)
            : redirect()->route('registrations.index');

        return $redirect->with(
            'status',
            'Registration cancelled. Any waitlisted attendee has been moved up automatically.',
        );
    }

    /**
     * The organizer's view of who is coming and who is waiting.
     */
    public function roster(Event $event, RegistrationService $registrations): View
    {
        Gate::authorize('manage', [Registration::class, $event]);

        $confirmed = Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_CONFIRMED)
            ->with(['user', 'attendance'])
            ->orderBy('registered_at')
            ->get();

        $waitlisted = Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_WAITLISTED)
            ->with('user')
            ->orderBy('registered_at')
            ->orderBy('id')
            ->get();

        return view('registrations.roster', [
            'event' => $event,
            'confirmed' => $confirmed,
            'waitlisted' => $waitlisted,
            'seatLimit' => $event->seatLimit(),
            'registrations' => $registrations,
        ]);
    }

    /**
     * Set the seat limit. Raising it pulls people off the waitlist straight away.
     */
    public function capacity(Request $request, Event $event, RegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('manage', [Registration::class, $event]);

        $data = $request->validate([
            'registration_capacity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        DB::transaction(function () use ($data, $event, $registrations): void {
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);
            $lockedEvent->update(['registration_capacity' => $data['registration_capacity'] ?? null]);
            if ($lockedEvent->seatLimit() !== null && $registrations->confirmedCount($lockedEvent) > $lockedEvent->seatLimit()) {
                throw ValidationException::withMessages(['registration_capacity' => 'Capacity cannot be below the confirmed registration count.']);
            }
            $registrations->promoteWaitlist($lockedEvent);
        });

        return redirect()->route('registrations.roster', $event)->with('status', 'Seat limit updated.');
    }
}
