<?php

namespace Tests\Feature;

use App\Actions\ReviewVenueReservation;
use App\Models\Club;
use App\Models\ClubProposal;
use App\Models\ClubRole;
use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\Registration;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntegrationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private function event(User $owner, int $capacity = 10): Event
    {
        return Event::factory()->create(['organizer_id' => $owner->id, 'club_name' => 'Robotics', 'title' => 'Robotics workshop',
            'proposal_status' => 'approved', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2), 'registration_capacity' => $capacity]);
    }

    private function venueReservation(Event $event, User $owner, int $capacity): Reservation
    {
        $venue = Venue::factory()->create(['name' => 'Hall', 'capacity' => $capacity, 'availability_status' => 'available']);

        return Reservation::factory()->create(['event_id' => $event->id, 'venue_id' => $venue->id, 'requester_id' => $owner->id,
            'starts_at' => $event->starts_at, 'ends_at' => $event->ends_at, 'status' => 'pending']);
    }

    public function test_approved_venue_limits_larger_manual_capacity_without_reordering_waitlist(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->event($owner);
        $reservation = $this->venueReservation($event, $owner, 1);
        app(ReviewVenueReservation::class)->handle($reservation->id, $admin, 'approved');
        $this->assertSame(1, $event->fresh()->seatLimit());
        $attendees = User::factory()->count(3)->create(['role' => 'member']);
        foreach ($attendees as $attendee) {
            $this->actingAs($attendee)->post(route('registrations.store', $event))->assertRedirect()->assertSessionHasNoErrors();
        }
        $registrations = Registration::query()->where('event_id', $event->id)->orderBy('id')->get();
        $this->assertSame(['confirmed', 'waitlisted', 'waitlisted'], $registrations->pluck('status')->all());
        $this->actingAs($attendees[0])->delete(route('registrations.destroy', $registrations[0]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $registrations[1]->fresh()->status);
        $this->assertSame('waitlisted', $registrations[2]->fresh()->status);
    }

    public function test_venue_approval_and_capacity_reduction_refuse_to_displace_confirmed_students(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->event($owner);
        foreach (User::factory()->count(2)->create(['role' => 'member']) as $student) {
            $this->actingAs($student)->post(route('registrations.store', $event))->assertRedirect()->assertSessionHasNoErrors();
        }
        $reservation = $this->venueReservation($event, $owner, 1);
        $this->actingAs($admin)->post(route('reservations.review', $reservation), ['decision' => 'approved'])->assertSessionHasErrors('decision');
        $this->actingAs($owner)->post(route('registrations.capacity', $event), ['registration_capacity' => 1])->assertSessionHasErrors('registration_capacity');
        $this->assertSame(10, $event->fresh()->registration_capacity);
        $this->assertSame(2, $event->registrations()->where('status', 'confirmed')->count());
    }

    public function test_receipt_uploads_stay_private_and_reimbursement_is_recorded_once(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($owner);
        $data = ['event_id' => $event->id, 'description' => 'Supplies', 'amount' => '25.50', 'expense_date' => today()->toDateString()];
        $this->actingAs($owner)->post(route('expenses.store'), [...$data, 'receipt' => UploadedFile::fake()->create('script.php', 1)])->assertSessionHasErrors('receipt');
        $this->post(route('expenses.store'), [...$data, 'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $claim = ExpenseClaim::query()->firstOrFail();
        Storage::disk('local')->assertExists($claim->receipt_path);
        $this->get(route('expenses.receipt', $claim))->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'organizer']))->get(route('expenses.receipt', $claim))->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('expenses.review', $claim), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('expenses.reimburse', $claim), ['method' => 'cash'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('expenses.reimburse', $claim), ['method' => 'cash'])->assertSessionHasErrors('method');
        $this->assertDatabaseCount('reimbursements', 1);
    }

    public function test_proposal_access_validation_and_duplicate_approval_are_enforced(): void
    {
        $student = User::factory()->create(['role' => 'member']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($student)->post(route('club-proposals.store'), [])->assertSessionHasErrors(['name', 'objectives']);
        $this->post(route('club-proposals.store'), ['name' => 'Robotics', 'details' => 'Details', 'objectives' => 'Learn'])->assertRedirect()->assertSessionHasNoErrors();
        $proposal = ClubProposal::query()->firstOrFail();
        $this->actingAs(User::factory()->create())->get(route('club-proposals.show', $proposal))->assertForbidden();
        $this->actingAs($admin)->post(route('club-proposals.approve', $proposal))->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('club-proposals.approve', $proposal))->assertForbidden();
        $this->assertDatabaseCount('clubs', 1);
        $this->get(route('clubs.directory'))->assertOk()->assertSee('Robotics');
        $this->get(route('club-proposals.show', $proposal))->assertOk();
    }

    public function test_club_officers_cannot_send_announcements_outside_their_club(): void
    {
        $club = Club::factory()->create(['name' => 'Robotics']);
        $other = Club::factory()->create(['name' => 'Other club']);
        $officer = User::factory()->create(['role' => 'member']);
        ClubRole::factory()->create(['club_id' => $club->id, 'user_id' => $officer->id, 'role' => 'officer']);
        $data = ['title' => 'Club plans', 'body' => 'Meet tomorrow', 'audience' => 'members'];
        $this->actingAs($officer)->post(route('announcements.store'), $data)->assertSessionHasErrors('club_id');
        $this->post(route('announcements.store'), [...$data, 'club_id' => $other->id])->assertForbidden();
        $this->post(route('announcements.store'), [...$data, 'club_id' => $club->id])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_routes_have_callable_controller_actions_and_unique_names(): void
    {
        $names = [];
        foreach (Route::getRoutes() as $route) {
            if ($route->getName()) {
                $this->assertNotContains($route->getName(), $names);
                $names[] = $route->getName();
            }
            $action = $route->getActionName();
            if (str_starts_with($action, 'App\\Http\\Controllers\\')) {
                [$controller, $method] = array_pad(explode('@', $action), 2, '__invoke');
                $this->assertTrue(method_exists($controller, $method), $action);
            }
        }
    }

    public function test_legacy_role_aliases_keep_platform_and_club_privileges_separate(): void
    {
        $admin = User::factory()->create(['role' => 'university_admin']);
        $student = User::factory()->create(['role' => 'student']);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($student->isMember());
        $this->assertFalse($student->isOrganizer());
        $this->actingAs($student)->get(route('service-hours.create'))->assertOk();
        $this->get(route('tasks.mine'))->assertOk();
        $this->get(route('events.create'))->assertForbidden();
        $this->actingAs($admin)->get(route('events.reviews.index'))->assertOk();
    }
}
