<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Budget;
use App\Models\Candidate;
use App\Models\Certificate;
use App\Models\Club;
use App\Models\ClubRole;
use App\Models\DuesCharge;
use App\Models\Election;
use App\Models\ElectionPosition;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\Loan;
use App\Models\Membership;
use App\Models\Notification;
use App\Models\Registration;
use App\Models\ServiceEntry;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Models\VolunteerTask;
use App\Services\CertificateService;
use App\Services\DuesService;
use App\Services\ServiceHoursService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntegrationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function club(): Club
    {
        return Club::factory()->create(['name' => 'Robotics', 'details' => 'Student projects', 'objectives' => 'Learn']);
    }

    private function member(Club $club, ?User $user = null, string $status = 'active'): Membership
    {
        return Membership::factory()->create(['club_id' => $club->id, 'user_id' => ($user ?? User::factory()->create())->id, 'status' => $status]);
    }

    private function officer(Club $club, string $role = 'officer'): User
    {
        $user = User::factory()->create();
        ClubRole::factory()->create(['club_id' => $club->id, 'user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    private function event(User $owner, array $attributes = []): Event
    {
        return Event::factory()->create(array_merge(['organizer_id' => $owner->id, 'title' => 'Robotics workshop', 'club_name' => 'Robotics',
            'proposal_status' => 'approved', 'starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()], $attributes));
    }

    private function opportunity(User $owner): VolunteerOpportunity
    {
        return VolunteerOpportunity::factory()->create(['event_id' => $this->event($owner)->id, 'title' => 'Support team', 'slots_needed' => 3, 'status' => 'open']);
    }

    private function volunteer(VolunteerOpportunity $opportunity): User
    {
        $user = User::factory()->create();
        VolunteerApplication::factory()->create(['volunteer_opportunity_id' => $opportunity->id, 'user_id' => $user->id, 'status' => 'accepted']);

        return $user;
    }

    public function test_club_officer_reviews_only_their_club_and_duplicate_review_is_denied(): void
    {
        $club = $this->club();
        $officer = $this->officer($club);
        $pending = $this->member($club, status: 'pending');
        $foreign = $this->member($this->club(), status: 'pending');
        $this->actingAs($officer)->get(route('memberships.index'))->assertOk();
        $this->actingAs($officer)->post(route('memberships.approve', $foreign))->assertForbidden();
        $this->actingAs($officer)->post(route('memberships.approve', $pending))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('active', $pending->fresh()->status);
        $this->post(route('memberships.approve', $pending))->assertForbidden();
        $this->assertSame('pending', $foreign->fresh()->status);
    }

    public function test_student_application_validates_profile_and_rejects_duplicate_membership(): void
    {
        $student = User::factory()->create();
        $club = $this->club();
        $this->actingAs($student)->post(route('memberships.store'), [])->assertSessionHasErrors('club_id');
        $data = ['club_id' => $club->id, 'name' => 'Fictional Student', 'student_id' => 'DEMO123', 'department' => 'CSE', 'semester' => 'Fall'];
        $this->post(route('memberships.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('memberships', ['club_id' => $club->id, 'user_id' => $student->id, 'status' => 'pending']);
        $this->post(route('memberships.store'), $data)->assertSessionHasErrors('club_id');
        $this->assertDatabaseCount('memberships', 1);
    }

    public function test_treasurer_can_verify_only_their_club_dues_and_cannot_approve_twice(): void
    {
        $club = $this->club();
        $treasurer = $this->officer($club, 'treasurer');
        $member = $this->member($club);
        $service = app(DuesService::class);
        $charge = $service->createCharge($treasurer, ['club_id' => $club->id, 'title' => 'Annual fee', 'type' => array_key_first(DuesCharge::TYPES), 'amount' => '100.25', 'due_date' => today()->addDay()]);
        $dues = $charge->memberDues()->firstOrFail();
        $payment = $service->submitPayment($dues, $member->user, ['method' => 'cash', 'payment_date' => today()->toDateString()]);
        $outsider = $this->officer($this->club(), 'treasurer');
        $this->actingAs($outsider)->post(route('dues.payments.approve', $payment))->assertForbidden();
        $this->actingAs($treasurer)->get(route('dues.show', $charge))->assertOk();
        $this->post(route('dues.payments.approve', $payment))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('paid', $dues->fresh()->status);
        $this->post(route('dues.payments.approve', $payment))->assertForbidden();
        $this->get(route('dues.receipt', $payment))->assertOk();
    }

    public function test_equipment_lending_reserves_capacity_and_records_return(): void
    {
        $club = $this->club();
        $officer = $this->officer($club);
        $membership = $this->member($club);
        $equipment = Equipment::factory()->create(['club_id' => $club->id, 'name' => 'Projector', 'quantity' => 1, 'is_active' => true]);
        $data = ['equipment_id' => $equipment->id, 'membership_id' => $membership->id, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(4), 'requested_quantity' => 1];
        $this->actingAs($membership->user)->post(route('loans.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $loan = Loan::query()->firstOrFail();
        $this->post(route('loans.store'), $data)->assertSessionHasErrors('requested_quantity');
        $this->actingAs($this->officer($this->club()))->post(route('loans.approve', $loan))->assertForbidden();
        $this->actingAs($officer)->post(route('loans.approve', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->travel(2)->hours();
        $this->post(route('loans.issue', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('issued', $loan->fresh()->status);
        $this->post(route('loans.return', $loan))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('returned', $loan->fresh()->status);
    }

    public function test_election_members_vote_once_results_wait_for_close_and_are_calculated(): void
    {
        $club = $this->club();
        $admin = User::factory()->create(['role' => 'admin']);
        $voter = $this->member($club)->user;
        $candidateUser = $this->member($club)->user;
        $election = Election::factory()->create(['club_id' => $club->id, 'created_by' => $admin->id, 'title' => 'Officer election',
            'status' => 'active', 'start_date' => now()->subHour(), 'end_date' => now()->addHour()]);
        $position = ElectionPosition::factory()->create(['election_id' => $election->id, 'name' => 'Secretary', 'seats' => 1]);
        $candidate = Candidate::factory()->create(['election_id' => $election->id, 'election_position_id' => $position->id,
            'user_id' => $candidateUser->id, 'current_position' => 'General Member', 'status' => 'approved']);
        $this->actingAs($admin)->post(route('elections.publish-results', $election))->assertSessionHasErrors('election');
        $this->actingAs($voter)->post(route('elections.cast-vote', $election), ['candidate_id' => $candidate->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ballots', 1);
        $this->post(route('elections.cast-vote', $election), ['candidate_id' => $candidate->id])->assertSessionHasErrors('vote');
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('elections.show', $election))->assertForbidden();
        $this->travel(2)->hours();
        $this->actingAs($admin)->post(route('elections.publish-results', $election))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($election->fresh()->results_published);
        $this->assertTrue($candidate->fresh()->is_winner);
        $this->assertDatabaseHas('club_position_assignments', ['club_id' => $club->id, 'user_id' => $candidateUser->id, 'position' => 'Secretary']);
    }

    public function test_task_evidence_is_private_and_supervisor_verifies_or_returns_it(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $opportunity = $this->opportunity($owner);
        $volunteer = $this->volunteer($opportunity);
        $task = VolunteerTask::factory()->create(['volunteer_opportunity_id' => $opportunity->id, 'assigned_to' => $volunteer->id, 'title' => 'Prepare room', 'status' => 'todo']);
        $this->actingAs($volunteer)->post(route('tasks.evidence.store', $task), ['evidence' => UploadedFile::fake()->create('bad.exe', 2)])->assertSessionHasErrors('evidence');
        $this->post(route('tasks.evidence.store', $task), ['evidence' => UploadedFile::fake()->create('report.pdf', 20, 'application/pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('submitted', $task->fresh()->status);
        Storage::disk('local')->assertExists($task->fresh()->evidence_path);
        $this->post(route('tasks.verify', $task), ['decision' => 'verified'])->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('tasks.evidence', $task))->assertForbidden();
        $this->actingAs($owner)->post(route('tasks.verify', $task), ['decision' => 'returned'])->assertSessionHasErrors('feedback');
        $this->post(route('tasks.verify', $task), ['decision' => 'verified'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('verified', $task->fresh()->status);
        $this->post(route('tasks.verify', $task), ['decision' => 'verified'])->assertStatus(409);
    }

    public function test_service_periods_calculate_hours_reject_overlap_and_require_review_reason(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $opportunity = $this->opportunity($owner);
        $volunteer = $this->volunteer($opportunity);
        $data = ['volunteer_opportunity_id' => $opportunity->id, 'starts_at' => now()->subHours(3)->toDateTimeString(), 'ends_at' => now()->subHour()->toDateTimeString()];
        $this->actingAs($volunteer)->post(route('service-hours.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $entry = ServiceEntry::query()->firstOrFail();
        $this->assertSame('2.00', $entry->hours);
        $this->post(route('service-hours.store'), $data)->assertSessionHasErrors('starts_at');
        $this->actingAs($owner)->post(route('service-hours.review', $entry), ['decision' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->post(route('service-hours.review', $entry), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(2, app(ServiceHoursService::class)->approvedHours($volunteer));
        $this->post(route('service-hours.review', $entry), ['decision' => 'approved'])->assertStatus(409);
    }

    public function test_participant_certificates_require_attendance_are_unique_and_verify_without_private_data(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($owner);
        $member = User::factory()->create();
        $this->actingAs($owner)->post(route('certificates.participant', $event), ['user_id' => $member->id])->assertSessionHasErrors('user_id');
        $registration = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $member->id, 'status' => 'confirmed']);
        Attendance::factory()->create(['event_id' => $event->id, 'user_id' => $member->id, 'registration_id' => $registration->id, 'checked_in_by' => $owner->id, 'checked_in_at' => now()]);
        $this->post(route('certificates.participant', $event), ['user_id' => $member->id])->assertRedirect()->assertSessionHasNoErrors();
        $certificate = Certificate::query()->firstOrFail();
        $this->post(route('certificates.participant', $event), ['user_id' => $member->id])->assertSessionHasErrors('user_id');
        $this->actingAs($member)->get(route('certificates.download', $certificate))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', app(CertificateService::class)->renderPdf($certificate));
        $this->getJson(route('certificates.verify', $certificate->certificate_number))->assertOk()->assertJsonPath('category', 'participant')->assertJsonMissingPath('user_id')->assertJsonMissingPath('email')->assertDontSee($member->name);
        $this->getJson(route('certificates.verify', 'missing'))->assertNotFound();
        $this->delete(route('registrations.destroy', $registration))->assertSessionHasErrors('registration');
    }

    public function test_budget_review_preserves_history_exact_totals_and_blocks_approved_edits(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $budget = Budget::factory()->create(['event_id' => $this->event($owner)->id, 'created_by' => $owner->id]);
        $this->actingAs($owner)->post(route('budgets.items.store', $budget), ['description' => 'Supplies', 'quantity' => 3, 'unit_cost' => '0.10'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(0.30, $budget->fresh()->total_amount);
        $this->post(route('budgets.submit', $budget))->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('budgets.review', $budget), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($admin)->post(route('budgets.review', $budget), ['decision' => 'revision_requested'])->assertSessionHasErrors('feedback');
        $this->post(route('budgets.review', $budget), ['decision' => 'approved'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('budget_reviews', ['budget_id' => $budget->id, 'reviewer_id' => $admin->id, 'decision' => 'approved']);
        $this->actingAs($owner)->post(route('budgets.items.store', $budget), ['description' => 'Extra', 'quantity' => 1, 'unit_cost' => '2.00'])->assertStatus(409);
        $this->delete(route('budgets.destroy', $budget))->assertStatus(409);
    }

    public function test_scheduled_club_announcements_deliver_once_and_exclude_other_clubs(): void
    {
        $club = $this->club();
        $owner = $this->officer($club);
        $owner->role = 'organizer';
        $owner->save();
        $member = $this->member($club)->user;
        $outsider = $this->member($this->club())->user;
        $this->actingAs($owner)->post(route('announcements.store'), ['title' => 'Private meeting', 'body' => 'Club plans', 'audience' => 'members', 'club_id' => $club->id, 'publish_at' => now()->addHour()->toDateTimeString()])->assertRedirect()->assertSessionHasNoErrors();
        $announcement = Announcement::query()->firstOrFail();
        $this->actingAs($member)->get(route('announcements.show', $announcement))->assertForbidden();
        $this->assertDatabaseCount('notifications', 0);
        $this->travel(2)->hours();
        $this->artisan('clubpilot:publish-announcements')->assertSuccessful();
        $this->artisan('clubpilot:publish-announcements')->assertSuccessful();
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', ['user_id' => $member->id]);
        $this->actingAs($outsider)->get(route('announcements.show', $announcement))->assertForbidden();
        $this->actingAs($member)->get(route('announcements.show', $announcement))->assertOk();
        $this->assertNotNull(Notification::query()->firstOrFail()->read_at);
    }

    public function test_feedback_requires_verified_attendance_after_the_event_and_is_unique(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($owner);
        $student = User::factory()->create();
        $data = ['event_id' => $event->id, 'rating' => 4, 'comments' => 'Helpful'];
        $this->actingAs($student)->post(route('feedback.store'), $data)->assertForbidden();
        $registration = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $student->id, 'status' => 'confirmed']);
        Attendance::factory()->create(['event_id' => $event->id, 'user_id' => $student->id, 'registration_id' => $registration->id, 'checked_in_by' => $owner->id, 'checked_in_at' => now()]);
        $this->post(route('feedback.store'), [...$data, 'rating' => 6])->assertSessionHasErrors('rating');
        $this->post(route('feedback.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('feedback.store'), $data)->assertSessionHasErrors('event_id');
        $this->assertDatabaseCount('feedback', 1);
    }

    public function test_analytics_and_csv_respect_club_boundaries_and_filters(): void
    {
        $club = $this->club();
        $officer = $this->officer($club);
        $this->member($club);
        $owner = User::factory()->create(['role' => 'organizer']);
        $this->event($owner, ['club_id' => $club->id]);
        $foreign = $this->event($owner, ['club_id' => $this->club()->id, 'title' => 'Private foreign event']);
        $this->actingAs($officer)->get(route('analytics.index'))->assertOk()->assertDontSee('Private foreign event');
        $csv = $this->get(route('analytics.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('active_memberships,1', $csv);
        $this->assertStringContainsString('events,1', $csv);
        $csv = $this->get(route('analytics.export', ['event_id' => $foreign->id]))->assertOk()->streamedContent();
        $this->assertStringContainsString('events,0', $csv);
        $this->actingAs(User::factory()->create())->get(route('analytics.export'))->assertForbidden();
    }

    public function test_all_feature_entry_pages_render_for_their_authorized_roles(): void
    {
        foreach (['admin', 'organizer', 'member'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            foreach (['dashboard', 'clubs.directory', 'club-proposals.index', 'memberships.index', 'elections.index', 'dues.index', 'equipment.index', 'loans.index', 'volunteers.index', 'service-hours.index', 'certificates.index', 'announcements.index', 'feedback.index'] as $route) {
                $response = $this->actingAs($user)->get(route($route));
                $this->assertContains($response->status(), [200, 302], $role.' '.$route.': '.substr($response->getContent(), 0, 150));
            }
        }
    }
}
