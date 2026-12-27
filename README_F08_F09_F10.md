# F08 · F09 · F10 — Event scheduling, registration and check-in

Added on top of F06 (event proposals) and F07 (venue reservations), following the
same conventions already used in this repo: thin controllers, a service per
feature, a policy per feature, and one dated migration that only adds columns to
the shared base tables.

## What each feature does

### F08 — Event session & agenda scheduling
An organizer breaks their **approved** event into sessions (talks, workshops,
breaks). The agenda is kept internally consistent by three rules:

- a session must run inside the approved event window;
- two sessions may not share a room at overlapping times;
- a speaker may not be booked into two sessions at once, even across events.

Overlap is half-open, matching the F07 venue rule — 10:00–11:00 and 11:00–12:00
sit back to back rather than clashing. The published agenda of an approved event
is readable by any signed-in user; only the owning organizer can change it.

### F09 — Event registration & automatic waitlisting
Seats are first come, first served. Once the seat limit is reached, further
attendees are **waitlisted automatically**, and whenever a confirmed seat is
released the next person in the queue is promoted automatically — no approval
step. Raising the seat limit promotes waiting attendees immediately.

The seat limit is the smaller of `events.registration_capacity` and the approved F07 venue capacity when both exist. With one limit, that limit applies; with neither set, the event is unlimited. Venue approval and capacity reduction cannot displace confirmed attendees. Cancellation after check-in requires attendance reversal first.

Each confirmed attendee receives a one-off `check_in_code`, which is released
again if they cancel.

### F10 — Event check-in & attendance verification
The organizer runs a check-in desk for their event. Attendance is only recorded
against a **confirmed** registration, so a waitlisted, cancelled or unknown
person cannot be marked present. A code from another event is rejected, and
nobody can be checked in twice. Attendance can also be recorded from the roster
when an attendee has lost their code, and a mistaken check-in can be reversed.

The desk is open from 24 h before the event starts until 24 h after it ends —
see `AttendanceService::CHECK_IN_OPENS_HOURS_BEFORE` / `CHECK_IN_CLOSES_HOURS_AFTER`
if you want a different window for the demo.

## Files added

| Area | Files |
| --- | --- |
| Migration | `database/migrations/2026_12_10_100000_add_event_scheduling_registration_and_attendance.php` |
| Models | `AgendaSession`, `Speaker`, `Registration`, `Attendance` (all previously empty stubs) |
| Services | `AgendaService`, `RegistrationService`, `AttendanceService` (stubs) |
| Policies | `AgendaPolicy`, `RegistrationPolicy`, `AttendancePolicy` (stubs) |
| Controllers | `AgendaController`, `RegistrationController`, `AttendanceController` (stubs) |
| Views | `resources/views/agenda/*`, `resources/views/registrations/*`, `resources/views/attendance/desk.blade.php` |
| Tests | `AgendaSchedulingTest`, `EventRegistrationTest`, `EventCheckInTest` (34 tests) |

Also restored `app/Actions/ReviewVenueReservation.php`, which F07's controller and
tests both reference but which was missing from the repository.

## Shared files touched — merge hot-spots

These four are the only shared files changed, and every change is **additive**,
in its own block at the end of the relevant section:

- `routes/web.php` — one block of 16 routes, marked `// F08`, `// F09`, `// F10`
- `app/Providers/AppServiceProvider.php` — one `Gate::policy()` line
- `resources/views/partials/nav.blade.php` — two nav links
- `resources/views/dashboard.blade.php` — one nav block
- `resources/views/events/show.blade.php` — one block of links
- `app/Models/Event.php`, `app/Models/User.php` — new relations only

`README_F11.txt` asks the F11 teammate to hand-edit the first three of these, so
expect to merge those three by hand. Keeping both sides is always correct —
nothing here replaces an existing line.

## Running it

```sh
composer install
php artisan migrate
php artisan test
```
