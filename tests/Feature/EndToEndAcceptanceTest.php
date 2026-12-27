<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Budget;
use App\Models\Candidate;
use App\Models\Certificate;
use App\Models\Club;
use App\Models\ClubPositionAssignment;
use App\Models\ClubProposal;
use App\Models\ClubRole;
use App\Models\DuesCharge;
use App\Models\Election;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\Feedback;
use App\Models\ImprovementAction;
use App\Models\Loan;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\Registration;
use App\Models\Reservation;
use App\Models\ServiceEntry;
use App\Models\Shift;
use App\Models\User;
use App\Models\Venue;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Models\VolunteerTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_twenty_features_share_one_operational_journey(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'member']);
        $admin = User::factory()->create(['role' => 'admin']);
        $officer = User::factory()->create(['role' => 'member']);
        $organizer = User::factory()->create(['role' => 'organizer']);
        $volunteer = User::factory()->create(['role' => 'member']);
        $waitingStudent = User::factory()->create(['role' => 'member']);

        $this->actingAs($student)->post(route('club-proposals.store'), ['name' => 'Robotics Club', 'details' => 'Build robots together.', 'objectives' => 'Learn engineering.'])->assertRedirect()->assertSessionHasNoErrors();
        $proposal = ClubProposal::query()->firstOrFail();
        $this->actingAs($admin)->post(route('club-proposals.approve', $proposal))->assertRedirect()->assertSessionHasNoErrors();
        $club = Club::query()->firstOrFail();
        $this->get(route('clubs.directory'))->assertOk()->assertSee('Robotics Club');
        ClubRole::factory()->create(['club_id' => $club->id, 'user_id' => $officer->id, 'role' => 'officer']);
        ClubRole::factory()->create(['club_id' => $club->id, 'user_id' => $organizer->id, 'role' => 'organizer']);
        $this->actingAs($student)->post(route('memberships.store'), ['club_id' => $club->id, 'name' => 'Fictional Student', 'student_id' => 'DEMO470', 'department' => 'CSE', 'semester' => 'Fall'])->assertRedirect()->assertSessionHasNoErrors();
        $membership = Membership::query()->where('user_id', $student->id)->firstOrFail();
        $this->actingAs($officer)->post(route('memberships.approve', $membership))->assertRedirect()->assertSessionHasNoErrors();

        ClubPositionAssignment::factory()->create(['club_id' => $club->id, 'user_id' => $student->id, 'position' => 'General Member', 'assigned_by' => $admin->id]);
        $this->actingAs($admin)->post(route('elections.store'), ['club_id' => $club->id, 'title' => 'Club officer election',
            'nomination_start_date' => now()->subMinute(), 'nomination_end_date' => now()->addMinutes(10), 'start_date' => now()->addMinutes(11), 'end_date' => now()->addMinutes(20)])->assertRedirect()->assertSessionHasNoErrors();
        $election = Election::query()->firstOrFail();
        $this->post(route('elections.activate', $election))->assertRedirect()->assertSessionHasNoErrors();
        $position = $election->positions()->where('name', 'Treasurer')->firstOrFail();
        $this->actingAs($student)->post(route('elections.register-candidate', $election), ['election_position_id' => $position->id, 'manifesto' => 'Transparent accounts.'])->assertRedirect()->assertSessionHasNoErrors();
        $candidate = Candidate::query()->firstOrFail();
        $this->travel(12)->minutes();
        $this->post(route('elections.cast-vote', $election), ['candidate_id' => $candidate->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('elections.cast-vote', $election), ['candidate_id' => $candidate->id])->assertSessionHasErrors('vote');
        $this->travel(10)->minutes();
        $this->actingAs($admin)->post(route('elections.publish-results', $election))->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('elections.results', $election))->assertOk();
        $student->refresh();
        $this->assertTrue($student->canManageDues($club->id));

        $this->actingAs($student)->post(route('dues.store'), ['club_id' => $club->id, 'title' => 'Membership fee', 'type' => array_key_first(DuesCharge::TYPES), 'amount' => '100.00', 'due_date' => today()->addDay()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        $dues = DuesCharge::query()->firstOrFail()->memberDues()->firstOrFail();
        $this->post(route('dues.payments.store', $dues), ['method' => 'cash', 'payment_date' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();
        $payment = PaymentRecord::query()->firstOrFail();
        $this->post(route('dues.payments.approve', $payment))->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('dues.receipt', $payment))->assertOk();
        $this->assertSame('paid', $dues->fresh()->status);

        $this->actingAs($officer)->post(route('equipment.store'), ['club_id' => $club->id, 'name' => 'Projector', 'quantity' => 1, 'item_condition' => 'good'])->assertRedirect()->assertSessionHasNoErrors();
        $equipment = Equipment::query()->firstOrFail();
        $this->actingAs($student)->post(route('loans.store'), ['equipment_id' => $equipment->id, 'membership_id' => $membership->id, 'requested_quantity' => 1, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(3)])->assertRedirect()->assertSessionHasNoErrors();
        $loan = Loan::query()->firstOrFail();
        $this->actingAs($officer)->post(route('loans.approve', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->travel(90)->minutes();
        $this->post(route('loans.issue', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('loans.return', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('returned', $loan->fresh()->status);

        $starts = now()->addHours(2)->toDateTimeString();
        $ends = now()->addHours(5)->toDateTimeString();
        $this->actingAs($organizer)->post(route('events.store'), ['club_id' => $club->id, 'club_name' => $club->name, 'title' => 'Robotics Workshop', 'description' => 'Build a robot.', 'objectives' => 'Learn together.', 'starts_at' => $starts, 'ends_at' => $ends])->assertRedirect()->assertSessionHasNoErrors();
        $event = Event::query()->firstOrFail();
        $this->post(route('events.submit', $event))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('events.review', $event), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('venues.store'), ['name' => 'Workshop Hall', 'location' => 'Campus', 'capacity' => 1, 'availability_status' => 'available'])->assertRedirect()->assertSessionHasNoErrors();
        $venue = Venue::query()->firstOrFail();
        $this->actingAs($organizer)->post(route('events.reservations.store', $event), ['venue_id' => $venue->id, 'starts_at' => $starts, 'ends_at' => $ends])->assertRedirect()->assertSessionHasNoErrors();
        $reservation = Reservation::query()->firstOrFail();
        $this->actingAs($admin)->post(route('reservations.review', $reservation), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($organizer)->post(route('agenda.store', $event), ['title' => 'Build session', 'room' => 'Hall', 'starts_at' => $starts, 'ends_at' => $ends])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('agenda.index', $event))->assertOk()->assertSee('Build session');
        foreach ([$waitingStudent, $student, $volunteer] as $attendee) {
            $this->actingAs($attendee)->post(route('registrations.store', $event))->assertRedirect()->assertSessionHasNoErrors();
        }
        $cancelled = Registration::query()->where('user_id', $waitingStudent->id)->firstOrFail();
        $this->actingAs($waitingStudent)->delete(route('registrations.destroy', $cancelled))->assertRedirect()->assertSessionHasNoErrors();
        $registration = Registration::query()->where('user_id', $student->id)->firstOrFail();
        $this->assertSame('confirmed', $registration->status);

        $this->actingAs($organizer)->post(route('volunteers.store', $event), ['title' => 'Welcome team', 'slots_needed' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $opportunity = VolunteerOpportunity::query()->firstOrFail();
        $this->actingAs($volunteer)->post(route('volunteers.apply', $opportunity), ['message' => 'Happy to help.'])->assertRedirect()->assertSessionHasNoErrors();
        $application = VolunteerApplication::query()->firstOrFail();
        $this->actingAs($organizer)->post(route('volunteers.applications.review', $application), ['decision' => 'accepted'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('shifts.store', $opportunity), ['title' => 'Welcome desk', 'starts_at' => $starts, 'ends_at' => $ends, 'capacity' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $shift = Shift::query()->firstOrFail();
        $this->post(route('shifts.assign', $shift), ['user_id' => $volunteer->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('tasks.store', $opportunity), ['title' => 'Prepare attendance list', 'assigned_to' => $volunteer->id])->assertRedirect()->assertSessionHasNoErrors();
        $task = VolunteerTask::query()->firstOrFail();
        $this->actingAs($volunteer)->post(route('tasks.status', $task), ['status' => 'in_progress'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('tasks.evidence.store', $task), ['evidence' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($organizer)->post(route('tasks.verify', $task), ['decision' => 'verified'])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('budgets.store'), ['event_id' => $event->id, 'notes' => 'Workshop costs'])->assertRedirect()->assertSessionHasNoErrors();
        $budget = Budget::query()->firstOrFail();
        $this->post(route('budgets.items.store', $budget), ['description' => 'Parts', 'quantity' => 2, 'unit_cost' => '50.00'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('budgets.submit', $budget))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('budgets.review', $budget), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($organizer)->post(route('announcements.store'), ['title' => 'Workshop reminder', 'body' => 'Bring your check-in code.', 'audience' => 'all', 'club_id' => $club->id])->assertRedirect()->assertSessionHasNoErrors();
        $announcement = Announcement::query()->firstOrFail();
        $this->actingAs($student)->get(route('announcements.show', $announcement))->assertOk();

        $this->travel(3)->hours();
        $this->actingAs($organizer)->post(route('attendance.store', $event), ['check_in_code' => $registration->check_in_code])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('certificates.participant', $event), ['user_id' => $student->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->travel(3)->hours();
        $this->actingAs($volunteer)->post(route('service-hours.store'), ['volunteer_opportunity_id' => $opportunity->id, 'starts_at' => $starts, 'ends_at' => $ends])->assertRedirect()->assertSessionHasNoErrors();
        $entry = ServiceEntry::query()->firstOrFail();
        $this->actingAs($organizer)->post(route('service-hours.review', $entry), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('certificates.store', $opportunity), ['user_id' => $volunteer->id])->assertRedirect()->assertSessionHasNoErrors();
        foreach (Certificate::query()->get() as $certificate) {
            $this->get(route('certificates.download', $certificate))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }
        $this->assertDatabaseCount('certificates', 2);
        $this->post(route('expenses.store'), ['event_id' => $event->id, 'description' => 'Parts purchased', 'amount' => '90.00', 'expense_date' => today()->toDateString(), 'receipt' => UploadedFile::fake()->create('receipt.pdf', 10, 'application/pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $claim = ExpenseClaim::query()->firstOrFail();
        $this->actingAs($admin)->post(route('expenses.review', $claim), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('expenses.reimburse', $claim), ['method' => 'cash', 'reference' => 'DEMO-MANUAL'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($student)->post(route('feedback.store'), ['event_id' => $event->id, 'rating' => 5, 'comments' => 'More sessions please.'])->assertRedirect()->assertSessionHasNoErrors();
        $feedback = Feedback::query()->firstOrFail();
        $this->actingAs($organizer)->post(route('improvement-actions.store'), ['event_id' => $event->id, 'feedback_id' => $feedback->id, 'title' => 'Add another session', 'description' => 'Plan an additional workshop.', 'status' => 'pending'])->assertRedirect()->assertSessionHasNoErrors();
        $action = ImprovementAction::query()->firstOrFail();
        $this->get(route('improvement-actions.show', $action))->assertOk();
        $this->get(route('analytics.index'))->assertOk()->assertSee('Robotics Workshop');
        $csv = $this->get(route('analytics.export', ['club_id' => $club->id]))->assertOk()->streamedContent();
        $this->assertStringContainsString('attended,1', $csv);
        $this->assertStringContainsString('reimbursements,90', $csv);
        $this->assertSame('verified', $task->fresh()->status);
        $this->assertSame('approved', $entry->fresh()->status);
    }
}
