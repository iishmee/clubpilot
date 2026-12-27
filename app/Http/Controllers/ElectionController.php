<?php

namespace App\Http\Controllers;

use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Club;
use App\Models\ClubPositionAssignment;
use App\Models\Election;
use App\Models\Membership;
use App\Models\User;
use App\Services\ElectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ElectionController extends Controller
{
    public function __construct(
        private ElectionService $electionService
    ) {}

    private function authenticatedUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function authorizeAdmin(): User
    {
        $user = $this->authenticatedUser();

        abort_unless($user->isUniversityAdmin(), 403);

        return $user;
    }

    private function authorizeElectionAccess(
        Election $election
    ): User {
        $user = $this->authenticatedUser();

        if ($user->isUniversityAdmin()) {
            return $user;
        }

        abort_unless($user->isStudent(), 403);

        $activeMembership = Membership::query()
            ->where('club_id', $election->club_id)
            ->where('user_id', $user->id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->exists();

        abort_unless($activeMembership, 403);

        abort_if(
            $election->status === Election::STATUS_DRAFT,
            403
        );

        return $user;
    }

    public function index()
    {
        $user = $this->authenticatedUser();

        $query = Election::query()
            ->with(['club', 'creator'])
            ->withCount(['positions', 'candidates']);

        if (! $user->isUniversityAdmin()) {

            abort_unless($user->isStudent(), 403);

            $clubIds = Membership::query()
                ->where('user_id', $user->id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->pluck('club_id');

            $query->whereIn('club_id', $clubIds)
                ->where(
                    'status',
                    '!=',
                    Election::STATUS_DRAFT
                );
        }

        $elections = $query
            ->latest()
            ->paginate(15);

        return view('elections.index', compact(
            'elections',
            'user'
        ));
    }

    public function create()
    {
        $this->authorizeAdmin();

        $unfinishedClubIds = Election::query()
            ->whereIn('status', [
                Election::STATUS_DRAFT,
                Election::STATUS_ACTIVE,
            ])
            ->pluck('club_id');

        $clubs = Club::query()
            ->whereNotIn('id', $unfinishedClubIds)
            ->orderBy('name')
            ->get();

        return view('elections.create', compact('clubs'));
    }

    public function store(Request $request)
    {
        $admin = $this->authorizeAdmin();

        $validated = $request->validate([
            'club_id' => [
                'required',
                'integer',
                'exists:clubs,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'nomination_start_date' => [
                'required',
                'date',
            ],

            'nomination_end_date' => [
                'required',
                'date',
                'after:nomination_start_date',
            ],

            'start_date' => [
                'required',
                'date',
                'after_or_equal:nomination_end_date',
            ],

            'end_date' => [
                'required',
                'date',
                'after:start_date',
                'after:now',
            ],
        ]);

        $election = $this->electionService
            ->createElection($admin, $validated);

        return redirect()
            ->route('elections.show', $election)
            ->with(
                'success',
                'Election created successfully.'
            );
    }

    public function show(Election $election)
    {
        $user = $this->authorizeElectionAccess($election);

        $election->load([
            'club',
            'creator',
            'publisher',
            'positions.candidates.user',
        ]);

        $currentPosition = null;

        $eligiblePositions = [];

        $eligibleElectionPositions = collect();

        $myCandidate = null;

        $myVotes = collect();

        if ($user->isStudent()) {

            $assignment = ClubPositionAssignment::query()
                ->where('club_id', $election->club_id)
                ->where('user_id', $user->id)
                ->first();

            $currentPosition = $assignment?->position;

            $eligiblePositions = $this->electionService
                ->getEligiblePositions($election, $user);

            $eligibleElectionPositions = $election->positions
                ->whereIn('name', $eligiblePositions)
                ->values();

            $myCandidate = Candidate::query()
                ->with('position')
                ->where('election_id', $election->id)
                ->where('user_id', $user->id)
                ->first();

            $myVotes = Ballot::query()
                ->with([
                    'candidate.user',
                    'position',
                ])
                ->where('election_id', $election->id)
                ->where('voter_id', $user->id)
                ->get()
                ->keyBy('election_position_id');
        }

        return view('elections.show', compact(
            'election',
            'user',
            'currentPosition',
            'eligiblePositions',
            'eligibleElectionPositions',
            'myCandidate',
            'myVotes'
        ));
    }

    public function activate(Election $election)
    {
        $admin = $this->authorizeAdmin();

        $this->electionService->activateElection(
            $election,
            $admin
        );

        return redirect()
            ->route('elections.show', $election)
            ->with(
                'success',
                'Election activated successfully.'
            );
    }

    public function registerCandidate(
        Request $request,
        Election $election
    ) {
        $student = $this->authorizeElectionAccess($election);

        abort_unless($student->isStudent(), 403);

        $validated = $request->validate([
            'election_position_id' => [
                'required',
                'integer',
                'exists:election_positions,id',
            ],

            'manifesto' => [
                'nullable',
                'string',
                'max:3000',
            ],
        ]);

        $this->electionService->registerCandidate(
            $election,
            $student,
            $validated
        );

        return redirect()
            ->route('elections.show', $election)
            ->with(
                'success',
                'Candidate registration completed successfully.'
            );
    }

    public function vote(Election $election)
    {
        $student = $this->authorizeElectionAccess($election);

        abort_unless($student->isStudent(), 403);

        if (! $election->isVotingOpen()) {
            return redirect()
                ->route('elections.show', $election)
                ->withErrors([
                    'election' => 'Voting is currently closed.',
                ]);
        }

        $election->load([
            'club',
            'positions.candidates' => function ($query) use (
                $election
            ) {
                $query
                    ->where(
                        'status',
                        Candidate::STATUS_APPROVED
                    )
                    ->whereIn(
                        'user_id',
                        Membership::query()
                            ->select('user_id')
                            ->where(
                                'club_id',
                                $election->club_id
                            )
                            ->where(
                                'status',
                                Membership::STATUS_ACTIVE
                            )
                    )
                    ->with('user');
            },
        ]);

        $myVotes = Ballot::query()
            ->with([
                'candidate.user',
                'position',
            ])
            ->where('election_id', $election->id)
            ->where('voter_id', $student->id)
            ->get()
            ->keyBy('election_position_id');

        return view('elections.vote', compact(
            'election',
            'student',
            'myVotes'
        ));
    }

    public function castVote(
        Request $request,
        Election $election
    ) {
        $student = $this->authorizeElectionAccess($election);

        abort_unless($student->isStudent(), 403);

        $validated = $request->validate([
            'candidate_id' => [
                'required',
                'integer',
                'exists:candidates,id',
            ],
        ]);

        $this->electionService->castVote(
            $election,
            $student,
            (int) $validated['candidate_id']
        );

        return redirect()
            ->route('elections.vote', $election)
            ->with(
                'success',
                'Your vote has been submitted successfully.'
            );
    }

    public function results(Election $election)
    {
        $user = $this->authorizeElectionAccess($election);

        $election->load([
            'club',
            'publisher',
        ]);

        if ($election->results_published) {

            $results = [];

            foreach ($election->positions()->get() as $position) {

                $candidates = Candidate::query()
                    ->with('user')
                    ->where('election_id', $election->id)
                    ->where(
                        'election_position_id',
                        $position->id
                    )
                    ->where(
                        'status',
                        Candidate::STATUS_APPROVED
                    )
                    ->orderByDesc('total_votes')
                    ->orderBy('id')
                    ->get();

                $winners = $candidates
                    ->where('is_winner', true)
                    ->values();

                $results[$position->id] = [
                    'position' => $position,
                    'candidates' => $candidates,
                    'winners' => $winners,
                    'has_tie' => false,
                    'vacant_seats' => max(
                        0,
                        $position->seats - $winners->count()
                    ),
                ];
            }

        } else {

            abort_unless(
                $user->isUniversityAdmin(),
                403
            );

            $results = $this->electionService
                ->calculateResults($election, $user);
        }

        $hasTie = collect($results)->contains(
            fn ($result) => $result['has_tie']
        );

        return view('elections.results', compact(
            'election',
            'user',
            'results',
            'hasTie'
        ));
    }

    public function publishResults(Election $election)
    {
        $admin = $this->authorizeAdmin();

        $this->electionService->publishResults(
            $election,
            $admin
        );

        return redirect()
            ->route('elections.results', $election)
            ->with(
                'success',
                'Election results published and club positions updated successfully.'
            );
    }

    public function cancel(Election $election)
    {
        $admin = $this->authorizeAdmin();

        $this->electionService->cancelElection(
            $election,
            $admin
        );

        return redirect()
            ->route('elections.index')
            ->with(
                'success',
                'Election cancelled successfully.'
            );
    }
}
