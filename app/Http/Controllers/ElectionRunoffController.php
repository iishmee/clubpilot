<?php

namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\ElectionPosition;
use App\Models\ElectionRunoff;
use App\Models\ElectionRunoffBallot;
use App\Models\Membership;
use App\Models\User;
use App\Services\ElectionRunoffService;
use Illuminate\Http\Request;

class ElectionRunoffController extends Controller
{
    public function __construct(
        private ElectionRunoffService $runoffService
    ) {
    }

    private function authorizeElectionAccess(
        Request $request,
        Election $election
    ): User {

        $user = $request->user();

        abort_unless($user instanceof User, 401);

        if ($user->isUniversityAdmin()) {
            return $user;
        }

        abort_unless($user->isStudent(), 403);

        abort_if(
            $election->status === Election::STATUS_DRAFT,
            403
        );

        $membership = Membership::query()
            ->where('club_id', $election->club_id)
            ->where('user_id', $user->id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->exists();

        abort_unless($membership, 403);

        return $user;
    }

    public function index(
        Request $request,
        Election $election
    ) {

        $user = $this->authorizeElectionAccess(
            $request,
            $election
        );

        $election->load('club');

        $runoffs = ElectionRunoff::query()
            ->with([
                'position',
                'candidates.user',
            ])
            ->whereHas('position', function ($query) use ($election) {

                $query->where('election_id', $election->id);

            })
            ->orderBy('election_position_id')
            ->orderByDesc('round')
            ->get();

        return view('elections.runoffs.index', compact(
            'election',
            'runoffs',
            'user'
        ));
    }

    public function store(
        Request $request,
        ElectionPosition $position
    ) {

        $admin = $request->user();

        abort_unless(
            $admin instanceof User &&
            $admin->isUniversityAdmin(),
            403
        );

        $validated = $request->validate([
            'starts_at' => [
                'required',
                'date',
            ],

            'ends_at' => [
                'required',
                'date',
                'after:starts_at',
                'after:now',
            ],
        ]);

        $runoff = $this->runoffService->createRunoff(
            $position,
            $admin,
            $validated
        );

        return redirect()
            ->route('elections.runoffs.show', $runoff)
            ->with(
                'success',
                'Runoff election created successfully.'
            );
    }

    public function show(
        Request $request,
        ElectionRunoff $runoff
    ) {

        $runoff->load([
            'position.election.club',
            'candidates.user',
            'creator',
        ]);

        $election = $runoff->position->election;

        $user = $this->authorizeElectionAccess(
            $request,
            $election
        );

        $myBallot = null;

        $voteCounts = collect();

        $activeMemberIds = Membership::query()
            ->where('club_id', $election->club_id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->pluck('user_id');

        $latestRunoffId = ElectionRunoff::query()
            ->where(
                'election_position_id',
                $runoff->election_position_id
            )
            ->orderByDesc('round')
            ->value('id');

        $isLatestRound = (int) $latestRunoffId === (int) $runoff->id;

        if ($user->isStudent()) {

            $myBallot = ElectionRunoffBallot::query()
                ->with('candidate.user')
                ->where('runoff_id', $runoff->id)
                ->where('voter_id', $user->id)
                ->first();
        }

        $canVote = $user->isStudent()
            && $runoff->isVotingOpen()
            && $isLatestRound
            && !$myBallot;

        $canViewResults = $election->results_published
            || (
                $user->isUniversityAdmin()
                && $runoff->hasEnded()
            );

        if ($canViewResults) {

            $voteCounts = ElectionRunoffBallot::query()
                ->where('runoff_id', $runoff->id)
                ->selectRaw(
                    'candidate_id, COUNT(*) AS vote_count'
                )
                ->groupBy('candidate_id')
                ->pluck('vote_count', 'candidate_id');
        }

        return view('elections.runoffs.show', compact(
            'runoff',
            'election',
            'user',
            'myBallot',
            'voteCounts',
            'activeMemberIds',
            'isLatestRound',
            'canVote',
            'canViewResults'
        ));
    }

    public function castVote(
        Request $request,
        ElectionRunoff $runoff
    ) {

        $election = $runoff->position->election;

        $student = $this->authorizeElectionAccess(
            $request,
            $election
        );

        abort_unless($student->isStudent(), 403);

        $validated = $request->validate([
            'candidate_id' => [
                'required',
                'integer',
                'exists:candidates,id',
            ],
        ]);

        $this->runoffService->castVote(
            $runoff,
            $student,
            (int) $validated['candidate_id']
        );

        return redirect()
            ->route('elections.runoffs.show', $runoff)
            ->with(
                'success',
                'Your runoff vote has been submitted successfully.'
            );
    }
}
