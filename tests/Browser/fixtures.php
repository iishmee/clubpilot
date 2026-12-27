<?php

/** Populate only the explicitly isolated database used by Playwright acceptance. */
use App\Models\AgendaSession;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Ballot;
use App\Models\Budget;
use App\Models\Candidate;
use App\Models\Club;
use App\Models\ClubProposal;
use App\Models\ClubRole;
use App\Models\DuesCharge;
use App\Models\Election;
use App\Models\ElectionPosition;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\Feedback;
use App\Models\ImprovementAction;
use App\Models\Loan;
use App\Models\Membership;
use App\Models\Registration;
use App\Models\Reservation;
use App\Models\Speaker;
use App\Models\User;
use App\Models\Venue;
use App\Models\VolunteerApplication;
use App\Models\VolunteerOpportunity;
use App\Services\DuesService;
use App\Services\ServiceHoursService;
use App\Services\ShiftService;
use App\Services\VolunteerTaskService;
use App\Support\SimplePdf;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || getenv('CLUBPILOT_VISUAL_ACCEPTANCE') !== '1' || ! str_ends_with(DB::connection()->getDatabaseName(), '/clubpilot_demo.sqlite')) {
    throw new RuntimeException('Visual fixtures require an explicitly isolated local demonstration database.');
}
if (Event::query()->where('title', 'Visual Live Robotics Workshop')->exists()) {
    throw new RuntimeException('Use a new isolated database for each acceptance run; existing fixtures are never reset.');
}
$users = [];
foreach (['admin', 'organizer', 'officer', 'treasurer', 'member', 'volunteer'] as $index => $role) {
    $users[$role] = User::query()->where('email', $role.'@clubpilot.example.test')->firstOrFail();
    $users[$role]->forceFill(['student_id' => 'VISUAL'.(1000 + $index), 'department' => 'CSE', 'semester' => 'Fall 2026'])->save();
}
$club = Club::query()->firstOrFail();
$joinClub = Club::query()->create(['name' => 'Visual Creative Arts Club', 'details' => 'Fictional second club for membership acceptance.', 'objectives' => 'Make art together.']);
ClubRole::query()->create(['club_id' => $joinClub->id, 'user_id' => $users['officer']->id, 'role' => 'officer']);
ClubRole::query()->create(['club_id' => $joinClub->id, 'user_id' => $users['organizer']->id, 'role' => 'organizer']);
$proposal = ClubProposal::query()->create(['user_id' => $users['member']->id, 'name' => 'Visual Astronomy Club Proposal', 'details' => 'Fictional proposal for visual approval testing.', 'objectives' => 'Explore astronomy.', 'status' => 'pending']);
$event = Event::query()->create(['organizer_id' => $users['organizer']->id, 'club_id' => $club->id, 'club_name' => $club->name,
    'title' => 'Visual Live Robotics Workshop', 'description' => 'A populated event for browser acceptance.', 'objectives' => 'Verify the complete attendee and volunteer journey.',
    'starts_at' => now()->subHour()->startOfMinute(), 'ends_at' => now()->addHours(2)->startOfMinute(), 'proposal_status' => 'approved', 'registration_capacity' => 2]);
$past = Event::query()->create(['organizer_id' => $users['organizer']->id, 'club_id' => $club->id, 'club_name' => $club->name,
    'title' => 'Visual Completed Service Day', 'description' => 'Completed fictional event for feedback and certificate testing.', 'objectives' => 'Recognize verified participation.',
    'starts_at' => now()->subHours(5)->startOfMinute(), 'ends_at' => now()->subHour()->startOfMinute(), 'proposal_status' => 'approved']);
$reviewEvent = Event::query()->create(['organizer_id' => $users['organizer']->id, 'club_id' => $club->id, 'club_name' => $club->name,
    'title' => 'Visual Event Awaiting Review', 'description' => 'Proposal waiting for administrator review.', 'objectives' => 'Practice club projects.',
    'starts_at' => now()->addDays(4)->setTime(10, 0), 'ends_at' => now()->addDays(4)->setTime(13, 0), 'proposal_status' => 'pending_review', 'submitted_at' => now()]);
$venue = Venue::query()->create(['name' => 'Visual Engineering Hall', 'location' => 'Fictional campus, floor 3', 'capacity' => 20, 'availability_status' => 'available']);
$reservation = Reservation::query()->create(['event_id' => $event->id, 'venue_id' => $venue->id, 'requester_id' => $users['organizer']->id,
    'starts_at' => $event->starts_at, 'ends_at' => $event->ends_at, 'status' => 'pending']);
$speaker = Speaker::query()->create(['name' => 'Fictional Robotics Speaker', 'bio' => 'A local demonstration speaker.']);
AgendaSession::query()->create(['event_id' => $event->id, 'speaker_id' => $speaker->id, 'title' => 'Introduction to team robotics', 'room' => 'Studio A', 'description' => 'Hands-on demonstration.', 'starts_at' => $event->starts_at, 'ends_at' => $event->starts_at->copy()->addHour()]);
$registrations = [];
foreach (['member', 'officer', 'volunteer'] as $index => $role) {
    $registrations[$role] = Registration::query()->create(['event_id' => $event->id, 'user_id' => $users[$role]->id, 'status' => $role === 'volunteer' ? 'waitlisted' : 'confirmed',
        'registered_at' => now()->subMinutes(30 - $index), 'confirmed_at' => $role === 'volunteer' ? null : now()->subMinutes(30), 'check_in_code' => $role === 'volunteer' ? null : 'VISUAL'.strtoupper(substr($role, 0, 2))]);
}
$pastRegistration = Registration::query()->create(['event_id' => $past->id, 'user_id' => $users['member']->id, 'status' => 'confirmed', 'registered_at' => now()->subDay(), 'confirmed_at' => now()->subDay(), 'check_in_code' => 'VISUALPAST']);
Attendance::query()->create(['event_id' => $past->id, 'user_id' => $users['member']->id, 'registration_id' => $pastRegistration->id, 'checked_in_by' => $users['organizer']->id, 'checked_in_at' => $past->starts_at, 'method' => 'manual']);
$opportunity = VolunteerOpportunity::query()->create(['event_id' => $event->id, 'title' => 'Visual Welcome and Accessibility Team', 'description' => 'Welcome attendees and support check-in.', 'slots_needed' => 2, 'status' => 'open']);
VolunteerApplication::query()->create(['volunteer_opportunity_id' => $opportunity->id, 'user_id' => $users['volunteer']->id, 'status' => 'accepted', 'reviewed_at' => now()]);
$application = VolunteerApplication::query()->create(['volunteer_opportunity_id' => $opportunity->id, 'user_id' => $users['member']->id, 'message' => 'I can prepare materials.', 'status' => 'pending']);
$pastOpportunity = VolunteerOpportunity::query()->create(['event_id' => $past->id, 'title' => 'Visual Service Day Helpers', 'slots_needed' => 3, 'status' => 'closed']);
VolunteerApplication::query()->create(['volunteer_opportunity_id' => $pastOpportunity->id, 'user_id' => $users['volunteer']->id, 'status' => 'accepted', 'reviewed_at' => now()->subDay()]);
$shift = app(ShiftService::class)->createShift($opportunity, ['title' => 'Registration desk', 'duties' => 'Prepare badges, welcome attendees and support the accessible entrance.', 'starts_at' => $event->starts_at, 'ends_at' => $event->ends_at, 'capacity' => 2]);
app(ShiftService::class)->assign($shift, $users['volunteer']->id);
$task = app(VolunteerTaskService::class)->create($opportunity, ['title' => 'Prepare accessible welcome materials', 'description' => 'Submit the completed checklist as evidence.', 'assigned_to' => $users['volunteer']->id, 'due_at' => $event->ends_at]);
$hours = app(ServiceHoursService::class)->log($users['volunteer'], $pastOpportunity, ['starts_at' => now()->subHours(4)->toDateTimeString(), 'ends_at' => now()->subHours(2)->toDateTimeString(), 'description' => 'Prepare and host the fictional workshop.']);
$budget = Budget::query()->create(['event_id' => $event->id, 'created_by' => $users['organizer']->id, 'notes' => 'Fictional itemized event budget.', 'status' => 'draft']);
foreach ([['Robot components', 4, '125.50'], ['Printing and accessible materials', 10, '5.25'], ['Venue supplies', 2, '45.00']] as [$description, $quantity, $cost]) {
    $budget->items()->create(['description' => $description, 'quantity' => $quantity, 'unit_cost' => $cost]);
}
$receipt = (new SimplePdf)->centeredText('Fictional visual acceptance receipt', 400, 20)->output();
Storage::disk('local')->put('visual-fixtures/receipt.pdf', $receipt);
$claim = ExpenseClaim::query()->create(['event_id' => $event->id, 'user_id' => $users['organizer']->id, 'description' => 'Visual robotics component receipt', 'amount' => '125.50', 'expense_date' => today(), 'receipt_reference' => 'FICTIONAL-VISUAL-001', 'receipt_path' => 'visual-fixtures/receipt.pdf', 'status' => 'pending']);
$charge = app(DuesService::class)->createCharge($users['treasurer'], ['club_id' => $club->id, 'title' => 'Visual annual membership fee', 'type' => array_key_first(DuesCharge::TYPES), 'amount' => '125.50', 'due_date' => today()->addDays(14)]);
$membership = Membership::query()->where('club_id', $club->id)->where('user_id', $users['member']->id)->firstOrFail();
$dues = $charge->memberDues()->where('membership_id', $membership->id)->firstOrFail();
$equipment = Equipment::query()->create(['club_id' => $club->id, 'name' => 'Visual wireless microphone kit', 'quantity' => 3, 'category' => 'Audio', 'description' => 'Three fictional kits for lending acceptance.', 'item_condition' => 'good', 'is_active' => true]);
$loan = Loan::query()->create(['equipment_id' => $equipment->id, 'membership_id' => $membership->id, 'requested_quantity' => 1, 'starts_at' => now()->subMinutes(15), 'ends_at' => now()->addHours(3), 'status' => 'pending', 'request_note' => 'Fictional request is already in its issue window.']);
$election = Election::query()->create(['club_id' => $club->id, 'created_by' => $users['admin']->id, 'title' => 'Visual officer election — voting open', 'status' => 'active',
    'nomination_start_date' => now()->subDays(3), 'nomination_end_date' => now()->subDay(), 'start_date' => now()->subHour(), 'end_date' => now()->addDay()]);
$position = ElectionPosition::query()->create(['election_id' => $election->id, 'name' => 'Secretary', 'seats' => 1, 'display_order' => 1]);
$candidate = Candidate::query()->create(['election_id' => $election->id, 'election_position_id' => $position->id, 'user_id' => $users['officer']->id, 'current_position' => 'General Member', 'manifesto' => 'Make club communication clearer and more accessible.', 'status' => 'approved', 'registered_at' => now()->subDays(2)]);
$endedElection = Election::query()->create(['club_id' => $club->id, 'created_by' => $users['admin']->id, 'title' => 'Visual officer election — ready for results', 'status' => 'active', 'start_date' => now()->subDays(2), 'end_date' => now()->subDay()]);
$endedPosition = ElectionPosition::query()->create(['election_id' => $endedElection->id, 'name' => 'Secretary', 'seats' => 1, 'display_order' => 1]);
$endedCandidate = Candidate::query()->create(['election_id' => $endedElection->id, 'election_position_id' => $endedPosition->id, 'user_id' => $users['officer']->id, 'current_position' => 'General Member', 'manifesto' => 'Accessible club communication.', 'status' => 'approved']);
Ballot::query()->create(['election_id' => $endedElection->id, 'election_position_id' => $endedPosition->id, 'candidate_id' => $endedCandidate->id, 'voter_id' => $users['member']->id, 'voted_at' => now()->subDays(2)]);
$feedback = Feedback::query()->create(['event_id' => $past->id, 'user_id' => $users['officer']->id, 'rating' => 4, 'comments' => 'Keep more time for questions and improve signage.']);
$improvement = ImprovementAction::query()->create(['event_id' => $past->id, 'feedback_id' => $feedback->id, 'created_by' => $users['organizer']->id, 'title' => 'Improve accessible signage', 'description' => 'Add clear directional signs before the next workshop.', 'status' => 'in_progress', 'due_date' => today()->addDays(7)]);
$scheduled = Announcement::query()->create(['author_id' => $users['organizer']->id, 'club_id' => $club->id, 'title' => 'Visual scheduled workshop reminder', 'body' => 'A fictional due scheduled message.', 'audience' => 'all', 'publish_at' => now()->subMinute()]);
$ids = ['club' => $club->id, 'joinClub' => $joinClub->id, 'proposal' => $proposal->id, 'event' => $event->id, 'pastEvent' => $past->id, 'reviewEvent' => $reviewEvent->id, 'venue' => $venue->id,
    'reservation' => $reservation->id, 'opportunity' => $opportunity->id, 'pastOpportunity' => $pastOpportunity->id, 'application' => $application->id, 'task' => $task->id, 'hours' => $hours->id, 'shift' => $shift->id,
    'budget' => $budget->id, 'claim' => $claim->id, 'charge' => $charge->id, 'dues' => $dues->id, 'equipment' => $equipment->id, 'loan' => $loan->id, 'election' => $election->id, 'endedElection' => $endedElection->id,
    'candidate' => $candidate->id, 'feedback' => $feedback->id, 'improvement' => $improvement->id, 'scheduled' => $scheduled->id, 'registrations' => array_map(fn ($r) => $r->id, $registrations), 'users' => array_map(fn ($u) => $u->id, $users)];
file_put_contents(getenv('CLUBPILOT_VISUAL_OUTPUT').'/fixtures.json', json_encode($ids, JSON_PRETTY_PRINT));
file_put_contents(getenv('CLUBPILOT_VISUAL_OUTPUT').'/evidence.pdf', $receipt);
echo "Populated isolated visual fixtures.\n";
