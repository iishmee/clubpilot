<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F09 — Event registration and automatic waitlisting.
 */
class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_registers_and_receives_a_confirmed_seat_with_a_check_in_code(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $event = $this->event(capacity: 10);

        $this->actingAs($member)->post(route('registrations.store', $event))
            ->assertRedirect(route('registrations.index'))
            ->assertSessionHas('status', 'Your seat is confirmed. Bring your check-in code to the event.');

        $registration = Registration::query()->firstOrFail();
        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->status);
        $this->assertSame($member->id, $registration->user_id);
        $this->assertNotNull($registration->check_in_code);
        $this->assertNotNull($registration->confirmed_at);

        $this->actingAs($member)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee('Confirmed')
            ->assertSee($registration->check_in_code);
    }

    public function test_registrations_past_the_seat_limit_are_waitlisted_automatically(): void
    {
        $event = $this->event(capacity: 2);
        $first = $this->register($event);
        $second = $this->register($event);
        $third = User::factory()->create(['role' => 'member']);

        $this->actingAs($third)->post(route('registrations.store', $event))
            ->assertRedirect()
            ->assertSessionHas('status', 'This event is full, so you have been added to the waitlist automatically.');

        $this->assertSame(Registration::STATUS_CONFIRMED, $this->registrationFor($event, $first)->status);
        $this->assertSame(Registration::STATUS_CONFIRMED, $this->registrationFor($event, $second)->status);

        $waitlisted = $this->registrationFor($event, $third);
        $this->assertSame(Registration::STATUS_WAITLISTED, $waitlisted->status);
        $this->assertNull($waitlisted->check_in_code);

        $this->actingAs($third)->get(route('registrations.index'))
            ->assertOk()
            ->assertSee('Waitlisted')
            ->assertSee('number 1 on the waitlist');
    }

    public function test_cancelling_a_confirmed_seat_promotes_the_first_person_waiting(): void
    {
        $event = $this->event(capacity: 1);
        $holder = $this->register($event);
        $firstWaiting = $this->register($event);
        $secondWaiting = $this->register($event);

        $this->assertSame(Registration::STATUS_WAITLISTED, $this->registrationFor($event, $firstWaiting)->status);
        $this->assertSame(Registration::STATUS_WAITLISTED, $this->registrationFor($event, $secondWaiting)->status);

        $this->actingAs($holder)
            ->delete(route('registrations.destroy', $this->registrationFor($event, $holder)))
            ->assertRedirect(route('registrations.index'));

        $this->assertSame(Registration::STATUS_CANCELLED, $this->registrationFor($event, $holder)->status);

        $promoted = $this->registrationFor($event, $firstWaiting);
        $this->assertSame(Registration::STATUS_CONFIRMED, $promoted->status);
        $this->assertNotNull($promoted->check_in_code, 'A promoted attendee needs a check-in code.');

        // Only one seat was freed, so the queue behind them does not move.
        $this->assertSame(Registration::STATUS_WAITLISTED, $this->registrationFor($event, $secondWaiting)->status);
    }

    public function test_a_cancelled_seat_releases_the_check_in_code(): void
    {
        $event = $this->event(capacity: 5);
        $member = $this->register($event);
        $registration = $this->registrationFor($event, $member);
        $this->assertNotNull($registration->check_in_code);

        $this->actingAs($member)->delete(route('registrations.destroy', $registration))->assertRedirect();

        $this->assertNull($this->registrationFor($event, $member)->check_in_code);
    }

    public function test_an_attendee_cannot_register_twice_for_the_same_event(): void
    {
        $event = $this->event(capacity: 10);
        $member = $this->register($event);

        $this->actingAs($member)->post(route('registrations.store', $event))
            ->assertSessionHasErrors('event_id');

        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->count());
    }

    public function test_a_cancelled_attendee_can_register_again_and_joins_the_back_of_the_queue(): void
    {
        $event = $this->event(capacity: 1);
        $member = $this->register($event);
        $other = $this->register($event);

        $this->actingAs($member)
            ->delete(route('registrations.destroy', $this->registrationFor($event, $member)))
            ->assertRedirect();

        // The waiting attendee took the only seat, so re-registering waitlists them.
        $this->assertSame(Registration::STATUS_CONFIRMED, $this->registrationFor($event, $other)->status);

        $this->actingAs($member)->post(route('registrations.store', $event))->assertRedirect();

        $again = $this->registrationFor($event, $member);
        $this->assertSame(Registration::STATUS_WAITLISTED, $again->status);
        $this->assertNull($again->cancelled_at);
        $this->assertSame(2, Registration::query()->where('event_id', $event->id)->count());
    }

    public function test_registration_is_closed_until_the_event_is_approved_and_after_it_has_ended(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $member = User::factory()->create(['role' => 'member']);

        $pending = Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_PENDING_REVIEW,
        ]);
        $finished = Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_APPROVED,
            'starts_at' => '2020-01-01 10:00',
            'ends_at' => '2020-01-01 12:00',
        ]);

        $this->actingAs($member)->post(route('registrations.store', $pending))->assertForbidden();
        $this->actingAs($member)->post(route('registrations.store', $finished))->assertForbidden();

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_the_seat_limit_falls_back_to_the_confirmed_venue_capacity(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_APPROVED,
        ]);
        $venue = Venue::query()->create([
            'name' => 'Seminar Room',
            'location' => 'Library',
            'capacity' => 1,
            'availability_status' => 'available',
        ]);
        Reservation::query()->create([
            'event_id' => $event->id,
            'venue_id' => $venue->id,
            'requester_id' => $organizer->id,
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 12:00',
            'status' => Reservation::STATUS_APPROVED,
        ]);

        $this->assertSame(1, $event->seatLimit());

        $first = $this->register($event);
        $second = $this->register($event);

        $this->assertSame(Registration::STATUS_CONFIRMED, $this->registrationFor($event, $first)->status);
        $this->assertSame(Registration::STATUS_WAITLISTED, $this->registrationFor($event, $second)->status);
    }

    public function test_an_unlimited_event_confirms_everyone(): void
    {
        $event = $this->event(capacity: null);

        foreach (range(1, 3) as $ignored) {
            $member = $this->register($event);
            $this->assertSame(Registration::STATUS_CONFIRMED, $this->registrationFor($event, $member)->status);
        }
    }

    public function test_raising_the_seat_limit_promotes_waiting_attendees(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => 1,
        ]);
        $holder = $this->register($event);
        $waiting = $this->register($event);
        $alsoWaiting = $this->register($event);

        $this->actingAs($organizer)->post(route('registrations.capacity', $event), [
            'registration_capacity' => 3,
        ])->assertRedirect(route('registrations.roster', $event));

        foreach ([$holder, $waiting, $alsoWaiting] as $attendee) {
            $this->assertSame(Registration::STATUS_CONFIRMED, $this->registrationFor($event, $attendee)->status);
        }
    }

    public function test_only_the_organizer_and_admins_can_read_the_roster_or_change_the_seat_limit(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $otherOrganizer = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => 5,
        ]);
        $member = $this->register($event);

        $this->actingAs($organizer)->get(route('registrations.roster', $event))
            ->assertOk()
            ->assertSee($member->name);
        $this->actingAs($admin)->get(route('registrations.roster', $event))->assertOk();

        $this->actingAs($member)->get(route('registrations.roster', $event))->assertForbidden();
        $this->actingAs($otherOrganizer)->get(route('registrations.roster', $event))->assertForbidden();
        $this->actingAs($member)->post(route('registrations.capacity', $event), [
            'registration_capacity' => 100,
        ])->assertForbidden();
    }

    public function test_an_attendee_cannot_cancel_someone_elses_seat_but_the_organizer_can(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => 5,
        ]);
        $member = $this->register($event);
        $stranger = User::factory()->create(['role' => 'member']);
        $registration = $this->registrationFor($event, $member);

        $this->actingAs($stranger)->delete(route('registrations.destroy', $registration))->assertForbidden();
        $this->assertSame(Registration::STATUS_CONFIRMED, $registration->fresh()->status);

        $this->actingAs($organizer)->delete(route('registrations.destroy', $registration))
            ->assertRedirect(route('registrations.roster', $event));
        $this->assertSame(Registration::STATUS_CANCELLED, $registration->fresh()->status);
    }

    public function test_the_open_events_page_lists_approved_events_and_their_remaining_seats(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $member = User::factory()->create(['role' => 'member']);
        Event::query()->create([
            ...$this->eventAttributes($organizer),
            'title' => 'Open Science Fair',
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => 4,
        ]);
        Event::query()->create([
            ...$this->eventAttributes($organizer),
            'title' => 'Secret Draft Event',
            'proposal_status' => Event::STATUS_DRAFT,
        ]);

        $this->actingAs($member)->get(route('registrations.browse'))
            ->assertOk()
            ->assertSee('Open Science Fair')
            ->assertSee('4 of 4 seats left')
            ->assertDontSee('Secret Draft Event');
    }

    /**
     * @return array<string, mixed>
     */
    private function eventAttributes(User $organizer): array
    {
        return [
            'organizer_id' => $organizer->id,
            'club_name' => 'Science Club',
            'title' => 'Science Fair',
            'description' => 'A student event.',
            'objectives' => 'Share science.',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 12:00',
        ];
    }

    private function event(?int $capacity): Event
    {
        $organizer = User::factory()->create(['role' => 'organizer']);

        return Event::query()->create([
            ...$this->eventAttributes($organizer),
            'proposal_status' => Event::STATUS_APPROVED,
            'registration_capacity' => $capacity,
        ]);
    }

    /**
     * Register a brand new member and hand back that user.
     */
    private function register(Event $event): User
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
