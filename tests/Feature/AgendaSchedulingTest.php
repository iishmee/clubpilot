<?php

namespace Tests\Feature;

use App\Models\AgendaSession;
use App\Models\Event;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F08 — Event session and agenda scheduling.
 */
class AgendaSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_schedule_a_session_on_their_approved_event(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);

        $this->actingAs($organizer)->get(route('agenda.create', $event))->assertOk();
        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Opening keynote',
            'description' => 'Welcome and overview.',
            'room' => 'Hall A',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 11:00',
            'speaker_name' => 'Dr Rahman',
        ])->assertRedirect(route('agenda.index', $event))
            ->assertSessionHas('status', 'Session added to the agenda.');

        $session = AgendaSession::query()->firstOrFail();
        $this->assertSame('Opening keynote', $session->title);
        $this->assertSame('Hall A', $session->room);
        $this->assertSame($event->id, $session->event_id);
        $this->assertSame('Dr Rahman', $session->speaker?->name);

        $this->actingAs($organizer)->get(route('agenda.index', $event))
            ->assertOk()
            ->assertSee('Opening keynote')
            ->assertSee('Dr Rahman');
    }

    public function test_sessions_must_stay_inside_the_approved_event_window(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);

        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Late running workshop',
            'starts_at' => '2027-03-10 11:30',
            'ends_at' => '2027-03-10 13:00',
        ])->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('agenda_sessions', 0);
    }

    public function test_two_sessions_cannot_share_a_room_at_the_same_time(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);
        $this->agendaItem($event, 'Workshop A', '10:00', '11:00', 'Hall A');

        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Workshop B',
            'room' => 'Hall A',
            'starts_at' => '2027-03-10 10:30',
            'ends_at' => '2027-03-10 11:30',
        ])->assertSessionHasErrors('room');

        $this->assertDatabaseCount('agenda_sessions', 1);
    }

    public function test_back_to_back_sessions_and_parallel_rooms_are_allowed(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);
        $this->agendaItem($event, 'Workshop A', '10:00', '11:00', 'Hall A');

        // Same room, starts exactly when the first one ends.
        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Workshop B',
            'room' => 'Hall A',
            'starts_at' => '2027-03-10 11:00',
            'ends_at' => '2027-03-10 12:00',
        ])->assertRedirect();

        // Same time as the first one, but a different room.
        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Workshop C',
            'room' => 'Hall B',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 11:00',
        ])->assertRedirect();

        $this->assertDatabaseCount('agenda_sessions', 3);
    }

    public function test_a_speaker_cannot_be_booked_into_two_sessions_at_once(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);
        $speaker = Speaker::query()->create(['name' => 'Dr Rahman']);
        $this->agendaItem($event, 'Workshop A', '10:00', '11:00', 'Hall A', $speaker->id);

        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Workshop B',
            'room' => 'Hall B',
            'speaker_id' => $speaker->id,
            'starts_at' => '2027-03-10 10:30',
            'ends_at' => '2027-03-10 11:30',
        ])->assertSessionHasErrors('speaker_id');

        $this->assertDatabaseCount('agenda_sessions', 1);
    }

    public function test_rescheduling_a_session_does_not_clash_with_itself(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);
        $session = $this->agendaItem($event, 'Workshop A', '10:00', '11:00', 'Hall A');

        $this->actingAs($organizer)->get(route('agenda.edit', $session))
            ->assertOk()
            ->assertSee('Workshop A')
            ->assertSee('Hall A');

        $this->actingAs($organizer)->put(route('agenda.update', $session), [
            'title' => 'Workshop A (extended)',
            'room' => 'Hall A',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 11:30',
        ])->assertRedirect(route('agenda.index', $event))
            ->assertSessionHasNoErrors();

        $session->refresh();
        $this->assertSame('Workshop A (extended)', $session->title);
        $this->assertSame('2027-03-10 11:30:00', $session->ends_at->toDateTimeString());
    }

    public function test_only_the_owning_organizer_can_build_the_agenda(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $otherOrganizer = User::factory()->create(['role' => 'organizer']);
        $member = User::factory()->create(['role' => 'member']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);
        $session = $this->agendaItem($event, 'Workshop A', '10:00', '11:00', 'Hall A');

        foreach ([$otherOrganizer, $member] as $user) {
            $this->actingAs($user)->get(route('agenda.create', $event))->assertForbidden();
            $this->actingAs($user)->post(route('agenda.store', $event), [
                'title' => 'Hijacked session',
                'starts_at' => '2027-03-10 11:00',
                'ends_at' => '2027-03-10 12:00',
            ])->assertForbidden();
            $this->actingAs($user)->put(route('agenda.update', $session), [
                'title' => 'Hijacked session',
                'starts_at' => '2027-03-10 10:00',
                'ends_at' => '2027-03-10 11:00',
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('agenda.destroy', $session))->assertForbidden();
        }

        $this->assertDatabaseCount('agenda_sessions', 1);
    }

    public function test_an_agenda_cannot_be_built_before_the_event_is_approved(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_PENDING_REVIEW);

        $this->actingAs($organizer)->get(route('agenda.create', $event))->assertForbidden();
        $this->actingAs($organizer)->post(route('agenda.store', $event), [
            'title' => 'Too early',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 11:00',
        ])->assertForbidden();
    }

    public function test_members_can_read_the_published_agenda_of_an_approved_event(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $member = User::factory()->create(['role' => 'member']);
        $approved = $this->event($organizer, Event::STATUS_APPROVED);
        $draft = $this->event($organizer, Event::STATUS_DRAFT);
        $this->agendaItem($approved, 'Opening keynote', '10:00', '11:00', 'Hall A');

        $this->actingAs($member)->get(route('agenda.index', $approved))
            ->assertOk()
            ->assertSee('Opening keynote');

        $this->actingAs($member)->get(route('agenda.index', $draft))->assertForbidden();
    }

    public function test_organizer_can_remove_a_session(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($organizer, Event::STATUS_APPROVED);
        $session = $this->agendaItem($event, 'Workshop A', '10:00', '11:00', 'Hall A');

        $this->actingAs($organizer)->delete(route('agenda.destroy', $session))
            ->assertRedirect(route('agenda.index', $event));

        $this->assertDatabaseCount('agenda_sessions', 0);
    }

    private function event(User $organizer, string $status): Event
    {
        return Event::query()->create([
            'organizer_id' => $organizer->id,
            'club_name' => 'Science Club',
            'title' => 'Science Fair',
            'description' => 'A student event.',
            'objectives' => 'Share science.',
            'starts_at' => '2027-03-10 10:00',
            'ends_at' => '2027-03-10 12:00',
            'proposal_status' => $status,
        ]);
    }

    private function agendaItem(
        Event $event,
        string $title,
        string $start,
        string $end,
        ?string $room = null,
        ?int $speakerId = null,
    ): AgendaSession {
        return AgendaSession::query()->create([
            'event_id' => $event->id,
            'speaker_id' => $speakerId,
            'title' => $title,
            'room' => $room,
            'starts_at' => '2027-03-10 '.$start,
            'ends_at' => '2027-03-10 '.$end,
        ]);
    }
}
