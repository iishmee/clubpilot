<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Club;
use App\Models\Election;
use App\Models\ElectionPosition;
use App\Models\ElectionRunoff;
use App\Models\ElectionRunoffBallot;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ElectionRunoffService
{
    private function rankCandidates(
        Collection $candidates,
        array $votes,
        int $seats
    ): array {

        $ranked = $candidates
            ->filter(fn ($candidate) =>
                ($votes[$candidate->id] ?? 0) > 0
            )
            ->sortByDesc(fn ($candidate) =>
                $votes[$candidate->id] ?? 0
            )
            ->values();

        if ($ranked->count() <= $seats) {

            return [
                'winners' => $ranked,
                'tied' => collect(),
                'remaining_seats' => $seats - $ranked->count(),
            ];
        }

        $cutoff = $votes[$ranked[$seats - 1]->id];

        $confirmedWinners = $ranked
            ->filter(fn ($candidate) =>
                $votes[$candidate->id] > $cutoff
            )
            ->values();

        $tiedCandidates = $ranked
            ->filter(fn ($candidate) =>
                $votes[$candidate->id] === $cutoff
            )
            ->values();

        $remainingSeats = $seats - $confirmedWinners->count();

        if ($tiedCandidates->count() <= $remainingSeats) {

            return [
                'winners' => $ranked->take($seats)->values(),
                'tied' => collect(),
                'remaining_seats' => 0,
            ];
        }

        return [
            'winners' => $confirmedWinners,
            'tied' => $tiedCandidates,
            'remaining_seats' => $remainingSeats,
        ];
    }

    public function calculatePositionResult(
        ElectionPosition $position
    ): array {

        $election = $position->election;

        if (!$election || !$election->hasEnded()) {
            throw ValidationException::withMessages([
                'election' => 'The original voting period has not ended.',
            ]);
        }

        $candidates = Candidate::query()
            ->with('user')
            ->where('election_id', $election->id)
            ->where('election_position_id', $position->id)
            ->where('status', Candidate::STATUS_APPROVED)
            ->withCount('ballots')
            ->orderByDesc('ballots_count')
            ->orderBy('id')
            ->get();

        $activeMemberIds = Membership::query()
            ->where('club_id', $election->club_id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->pluck('user_id');

        $eligibleCandidates = $candidates
            ->whereIn('user_id', $activeMemberIds)
            ->values();

        $originalVotes = $candidates
            ->mapWithKeys(fn ($candidate) => [
                $candidate->id => (int) $candidate->ballots_count,
            ])
            ->all();

        $result = $this->rankCandidates(
            $eligibleCandidates,
            $originalVotes,
            $position->seats
        );

        $winners = $result['winners'];
        $tiedCandidates = $result['tied'];
        $remainingSeats = $result['remaining_seats'];

        $runoffs = ElectionRunoff::query()
            ->with('candidates.user')
            ->where('election_position_id', $position->id)
            ->orderBy('round')
            ->get();

        $latestRunoff = null;
        $runoffPending = false;

        foreach ($runoffs as $runoff) {

            $expectedIds = $tiedCandidates
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $registeredIds = $runoff->candidates
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            if (
                empty($expectedIds) ||
                $expectedIds !== $registeredIds ||
                $runoff->seats !== $remainingSeats
            ) {
                throw ValidationException::withMessages([
                    'results' => 'The runoff candidate list no longer matches the eligible tied candidates. Administrative review is required.',
                ]);
            }

            $latestRunoff = $runoff;

            if (!$runoff->hasEnded()) {

                $runoffPending = true;

                break;
            }

            $runoffVotes = ElectionRunoffBallot::query()
                ->where('runoff_id', $runoff->id)
                ->selectRaw('candidate_id, COUNT(*) AS vote_count')
                ->groupBy('candidate_id')
                ->pluck('vote_count', 'candidate_id')
                ->map(fn ($count) => (int) $count)
                ->all();

            if (array_sum($runoffVotes) === 0) {
                continue;
            }

            $roundResult = $this->rankCandidates(
                $tiedCandidates,
                $runoffVotes,
                $remainingSeats
            );

            $winners = $winners
                ->concat($roundResult['winners'])
                ->values();

            $tiedCandidates = $roundResult['tied'];

            $remainingSeats = $roundResult['remaining_seats'];
        }

        $hasTie = $tiedCandidates->isNotEmpty();

        return [
            'position' => $position,
            'candidates' => $candidates,
            'winners' => $winners,
            'has_tie' => $hasTie,
            'tied_candidates' => $tiedCandidates,
            'runoff_seats' => $hasTie ? $remainingSeats : 0,
            'runoff_pending' => $runoffPending,
            'latest_runoff' => $latestRunoff,
            'runoffs' => $runoffs,
            'vacant_seats' => $hasTie
                ? null
                : max(0, $position->seats - $winners->count()),
        ];
    }

    public function createRunoff(
        ElectionPosition $position,
        User $admin,
        array $data
    ): ElectionRunoff {

        abort_unless($admin->isUniversityAdmin(), 403);

        return DB::transaction(function () use (
            $position,
            $admin,
            $data
        ) {

            $election = $position->election;

            Club::query()
                ->lockForUpdate()
                ->findOrFail($election->club_id);

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            $position = ElectionPosition::query()
                ->where('election_id', $election->id)
                ->lockForUpdate()
                ->findOrFail($position->id);

            if (!$election->canPublishResults()) {
                throw ValidationException::withMessages([
                    'election' => 'A runoff cannot be created for this election.',
                ]);
            }

            Membership::query()
                ->where('club_id', $election->club_id)
                ->lockForUpdate()
                ->get();

            $result = $this->calculatePositionResult($position);

            if (!$result['has_tie']) {
                throw ValidationException::withMessages([
                    'position' => 'This position does not require a runoff.',
                ]);
            }

            if ($result['runoff_pending']) {
                throw ValidationException::withMessages([
                    'runoff' => 'A runoff is already scheduled or in progress.',
                ]);
            }

            $startsAt = Carbon::parse($data['starts_at']);
            $endsAt = Carbon::parse($data['ends_at']);

            $latestRunoff = $result['latest_runoff'];

            $previousEnd = $latestRunoff
                ? $latestRunoff->ends_at
                : $election->end_date;

            if (
                $startsAt->lt($previousEnd) ||
                $startsAt->gte($endsAt) ||
                $endsAt->lte(now())
            ) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Please provide a valid runoff voting schedule.',
                ]);
            }

            $runoff = ElectionRunoff::create([
                'election_position_id' => $position->id,
                'created_by' => $admin->id,
                'round' => $latestRunoff
                    ? $latestRunoff->round + 1
                    : 1,
                'seats' => $result['runoff_seats'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ]);

            $runoff->candidates()->attach(
                $result['tied_candidates']
                    ->pluck('id')
                    ->all()
            );

            return $runoff->load('candidates.user');
        });
    }

    public function castVote(
        ElectionRunoff $runoff,
        User $student,
        int $candidateId
    ): ElectionRunoffBallot {

        abort_unless($student->isStudent(), 403);

        return DB::transaction(function () use (
            $runoff,
            $student,
            $candidateId
        ) {

            $election = $runoff->position->election;

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            $runoff = ElectionRunoff::query()
                ->lockForUpdate()
                ->findOrFail($runoff->id);

            $runoff->load('position.election');

            if (!$runoff->isVotingOpen()) {
                throw ValidationException::withMessages([
                    'runoff' => 'Runoff voting is currently closed.',
                ]);
            }

            $latestRunoffId = ElectionRunoff::query()
                ->where(
                    'election_position_id',
                    $runoff->election_position_id
                )
                ->orderByDesc('round')
                ->value('id');

            if ((int) $latestRunoffId !== (int) $runoff->id) {
                throw ValidationException::withMessages([
                    'runoff' => 'This runoff round is no longer available.',
                ]);
            }

            $membership = Membership::query()
                ->where('club_id', $election->club_id)
                ->where('user_id', $student->id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if (!$membership) {
                throw ValidationException::withMessages([
                    'membership' => 'Only active club members can vote.',
                ]);
            }

            $candidate = $runoff->candidates()
                ->where('candidates.id', $candidateId)
                ->where('candidates.status', Candidate::STATUS_APPROVED)
                ->first();

            if (!$candidate) {
                throw ValidationException::withMessages([
                    'candidate' => 'This candidate is not eligible for the runoff.',
                ]);
            }

            $candidateMembership = Membership::query()
                ->where('club_id', $election->club_id)
                ->where('user_id', $candidate->user_id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if (!$candidateMembership) {
                throw ValidationException::withMessages([
                    'candidate' => 'This candidate is no longer an active member.',
                ]);
            }

            $alreadyVoted = ElectionRunoffBallot::query()
                ->where('runoff_id', $runoff->id)
                ->where('voter_id', $student->id)
                ->exists();

            if ($alreadyVoted) {
                throw ValidationException::withMessages([
                    'vote' => 'You have already voted in this runoff round.',
                ]);
            }

            return ElectionRunoffBallot::create([
                'runoff_id' => $runoff->id,
                'candidate_id' => $candidate->id,
                'voter_id' => $student->id,
                'voted_at' => now(),
            ]);
        });
    }
}
