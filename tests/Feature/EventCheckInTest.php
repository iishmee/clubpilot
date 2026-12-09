<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * F10 — Event check-in and attendance verification.
 */
class EventCheckInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Stand at the door while the event is running.
        $this->travelTo(Carbon::parse('2027-03-10 10:30'));
    }

    public function test_organizer_checks_an_attendee_in_with_their_code(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($organizer)->post(route('attendance.store', $event), [
            'check_in_code' => $registration->check_in_code,
        ])->assertRedirect(route('attendance.desk', $event))
            ->assertSessionHas('status', $member->name.' is checked in.');

        $attendance = Attendance::query()->firstOrFail();
        $this->assertSame($member->id, $attendance->user_id);
        $this->assertSame($event->id, $attendance->event_id);
        $this->assertSame($registration->id, $attendance->registration_id);
        $this->assertSame($organizer->id, $attendance->checked_in_by);
        $this->assertSame(Attendance::METHOD_CODE, $attendance->method);
        $this->assertNotNull($attendance->checked_in_at);
    }

    public function test_the_code_is_accepted_in_any_letter_case_but_an_unknown_code_is_refused(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($organizer)->post(route('attendance.store', $event), [
            'check_in_code' => 'NOTACODE',
        ])->assertSessionHasErrors('check_in_code');
        $this->assertDatabaseCount('attendances', 0);

        $this->actingAs($organizer)->post(route('attendance.store', $event), [
            'check_in_code' => strtolower($registration->check_in_code),
        ])->assertRedirect();
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_the_same_attendee_cannot_be_checked_in_twice(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($organizer)->post(route('attendance.store', $event), [
            'check_in_code' => $registration->check_in_code,
        ])->assertRedirect();

        $this->actingAs($organizer)->from(route('attendance.desk', $event))->followingRedirects()
            ->post(route('attendance.store', $event), ['check_in_code' => $registration->check_in_code])
            ->assertOk()
            ->assertSee('This attendee has already been checked in.');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_a_waitlisted_attendee_cannot_be_checked_in(): void
    {
        [$organizer, $event] = $this->approvedEvent(capacity: 1);
        $this->confirmedAttendee($event);
        $waiting = $this->confirmedAttendee($event);
        $waitingRegistration = $this->registrationFor($event, $waiting);

        $this->assertSame(Registration::STATUS_WAITLISTED, $waitingRegistration->status);

        $this->actingAs($organizer)->post(route('attendance.manual', $waitingRegistration))
            ->assertSessionHasErrors('check_in_code');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_a_cancelled_registration_cannot_be_checked_in(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);
        $code = $registration->check_in_code;

        $this->actingAs($member)->delete(route('registrations.destroy', $registration))->assertRedirect();

        // The code was released on cancellation, so it no longer matches anyone.
        $this->actingAs($organizer)->post(route('attendance.store', $event), [
            'check_in_code' => $code,
        ])->assertSessionHasErrors('check_in_code');

        $this->actingAs($organizer)->post(route('attendance.manual', $registration))
            ->assertSessionHasErrors('check_in_code');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_a_code_from_another_event_is_not_accepted(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        [, $otherEvent] = $this->approvedEvent();
        $member = $this->confirmedAttendee($otherEvent);
        $otherCode = $this->registrationFor($otherEvent, $member)->check_in_code;

        $this->actingAs($organizer)->post(route('attendance.store', $event), [
            'check_in_code' => $otherCode,
        ])->assertSessionHasErrors('check_in_code');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_an_attendee_who_lost_their_code_can_be_checked_in_from_the_roster(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($organizer)->post(route('attendance.manual', $registration))
            ->assertRedirect(route('attendance.desk', $event));

        $attendance = Attendance::query()->firstOrFail();
        $this->assertSame(Attendance::METHOD_MANUAL, $attendance->method);
        $this->assertSame($member->id, $attendance->user_id);
    }

    public function test_a_check_in_recorded_by_mistake_can_be_reversed(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($organizer)->post(route('attendance.manual', $registration))->assertRedirect();
        $attendance = Attendance::query()->firstOrFail();

        $this->actingAs($organizer)->delete(route('attendance.destroy', $attendance))
            ->assertRedirect(route('attendance.desk', $event));

        $this->assertDatabaseCount('attendances', 0);

        // And the attendee can be checked in again afterwards.
        $this->actingAs($organizer)->post(route('attendance.manual', $registration))->assertRedirect();
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_only_the_owning_organizer_or_an_admin_can_run_the_desk(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $otherOrganizer = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = $this->confirmedAttendee($event);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($organizer)->get(route('attendance.desk', $event))->assertOk();
        $this->actingAs($admin)->get(route('attendance.desk', $event))->assertOk();

        foreach ([$otherOrganizer, $member] as $user) {
            $this->actingAs($user)->get(route('attendance.desk', $event))->assertForbidden();
            $this->actingAs($user)->post(route('attendance.store', $event), [
                'check_in_code' => $registration->check_in_code,
            ])->assertForbidden();
            $this->actingAs($user)->post(route('attendance.manual', $registration))->assertForbidden();
        }

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_is_closed_long_before_and_long_after_the_event(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $member = $this->confirmedAttendee($event);
        $code = $this->registrationFor($event, $member)->check_in_code;

        $this->travelTo(Carbon::parse('2027-03-01 10:00'));
        $this->actingAs($organizer)->post(route('attendance.store', $event), ['check_in_code' => $code])
            ->assertSessionHasErrors('check_in_code');

        $this->travelTo(Carbon::parse('2027-03-20 10:00'));
        $this->actingAs($organizer)->post(route('attendance.store', $event), ['check_in_code' => $code])
            ->assertSessionHasErrors('check_in_code');

        $this->assertDatabaseCount('attendances', 0);

        // Back inside the window it works.
        $this->travelTo(Carbon::parse('2027-03-10 10:30'));
        $this->actingAs($organizer)->post(route('attendance.store', $event), ['check_in_code' => $code])
            ->assertRedirect();
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_the_desk_reports_how_many_expected_attendees_have_arrived(): void
    {
        [$organizer, $event] = $this->approvedEvent();
        $present = $this->confirmedAttendee($event);
        $this->confirmedAttendee($event);
        $this->confirmedAttendee($event);
        $this->confirmedAttendee($event);

        $this->actingAs($organizer)->post(route('attendance.manual', $this->registrationFor($event, $present)))
            ->assertRedirect();

        $this->actingAs($organizer)->get(route('attendance.desk', $event))
            ->assertOk()
            ->assertSee('25%')
            ->assertSee('Checked in');
    }

    /**
     * @return array{0: User, 1: Event}
     */
    private function approvedEvent(?int $capacity = 50): array
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::query()->create([
            'organizer_id' => $organizer->id,
            'club_name' => 'Science Club',
            'title' => 'Science Fair',
            'description' => 'A student event.',
            'objectives' => 'Share science.',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 12:00',
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => $capacity,
        ]);

        return [$organizer, $event];
    }

    private function confirmedAttendee(Event $event): User
    {
        $member = User::factory()->create(['role' => 'member']);
        $this->actingAs($member)->post(route('registrations.store', $event))->assertRedirect();

        return $member;
    }

    private function registrationFor(Event $event, User $user): Registration
    {
        return Registration::query()
            ->where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->firstOrFail();
    }
}
