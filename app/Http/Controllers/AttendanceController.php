<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * F10 — Event check-in and attendance verification.
 */
class AttendanceController extends Controller
{
    /**
     * The check-in desk for one event.
     */
    public function desk(Event $event, AttendanceService $attendance): View
    {
        Gate::authorize('checkIn', [Attendance::class, $event]);

        $expected = Registration::query()
            ->where('event_id', $event->id)
            ->where('status', Registration::STATUS_CONFIRMED)
            ->with(['user', 'attendance.checkedInBy'])
            ->orderBy('registered_at')
            ->get();

        return view('attendance.desk', [
            'event' => $event,
            'expected' => $expected,
            'checkedInCount' => $attendance->checkedInCount($event),
            'attendanceRate' => $attendance->attendanceRate($event),
        ]);
    }

    /**
     * Verify an attendee from the code on their registration.
     */
    public function store(Request $request, Event $event, AttendanceService $attendance): RedirectResponse
    {
        Gate::authorize('checkIn', [Attendance::class, $event]);

        $data = $request->validate([
            'check_in_code' => ['required', 'string', 'max:64'],
        ]);

        $record = $attendance->checkInByCode($event, $request->user(), $data['check_in_code']);

        return redirect()->route('attendance.desk', $event)->with(
            'status',
            $record->user?->name
                ? $record->user->name.' is checked in.'
                : 'Attendee checked in.',
        );
    }

    /**
     * Verify an attendee straight from the roster when they have lost their code.
     */
    public function manual(Request $request, Registration $registration, AttendanceService $attendance): RedirectResponse
    {
        $event = $registration->event;
        abort_if($event === null, 404);
        Gate::authorize('checkIn', [Attendance::class, $event]);

        $attendance->checkInManually($registration, $request->user());

        return redirect()->route('attendance.desk', $event)->with(
            'status',
            ($registration->user?->name ?? 'Attendee').' is checked in.',
        );
    }

    /**
     * Reverse a check-in recorded by mistake.
     */
    public function destroy(Request $request, Attendance $attendance, AttendanceService $attendanceService): RedirectResponse
    {
        $event = $attendance->event;
        abort_if($event === null, 404);
        Gate::authorize('checkIn', [Attendance::class, $event]);

        $attendanceService->undoCheckIn($attendance, $request->user());

        return redirect()->route('attendance.desk', $event)->with('status', 'Check-in reversed.');
    }
}
