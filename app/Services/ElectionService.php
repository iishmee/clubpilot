<?php

namespace App\Services;

use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\Club;
use App\Models\ClubPositionAssignment;
use App\Models\Election;
use App\Models\ElectionPosition;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ElectionService
{
    private function authorizeAdmin(User $actor): void
    {
        abort_unless($actor->isUniversityAdmin(), 403);
    }

    private function ensureActiveMembership(
        int $clubId,
        User $student
    ): void {

        $membership = Membership::query()
            ->where('club_id', $clubId)
            ->where('user_id', $student->id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->lockForUpdate()
            ->first();

        if (! $student->isStudent() || ! $membership) {
            throw ValidationException::withMessages([
                'membership' => 'Only active club members can participate in this election.',
            ]);
        }
    }

    public function createElection(
        User $admin,
        array $data
    ): Election {

        $this->authorizeAdmin($admin);

        return DB::transaction(function () use ($admin, $data) {

            $club = Club::query()
                ->lockForUpdate()
                ->findOrFail($data['club_id']);

            $existingElection = Election::query()
                ->where('club_id', $club->id)
                ->whereIn('status', [
                    Election::STATUS_DRAFT,
                    Election::STATUS_ACTIVE,
                ])
                ->exists();

            if ($existingElection) {
                throw ValidationException::withMessages([
                    'club_id' => 'This club already has an unfinished election.',
                ]);
            }

            $nominationStart = Carbon::parse(
                $data['nomination_start_date']
            );

            $nominationEnd = Carbon::parse(
                $data['nomination_end_date']
            );

            $votingStart = Carbon::parse(
                $data['start_date']
            );

            $votingEnd = Carbon::parse(
                $data['end_date']
            );

            if (
                $nominationStart->gte($nominationEnd) ||
                $nominationEnd->gt($votingStart) ||
                $votingStart->gte($votingEnd) ||
                $votingEnd->lte(now())
            ) {
                throw ValidationException::withMessages([
                    'start_date' => 'Please provide a valid nomination and voting schedule.',
                ]);
            }

            $election = Election::create([
                'club_id' => $club->id,
                'created_by' => $admin->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'nomination_start_date' => $nominationStart,
                'nomination_end_date' => $nominationEnd,
                'start_date' => $votingStart,
                'end_date' => $votingEnd,
                'status' => Election::STATUS_DRAFT,
                'results_published' => false,
            ]);

            foreach (ElectionPosition::POSITIONS as $index => $position) {

                ElectionPosition::create([
                    'election_id' => $election->id,
                    'name' => $position,
                    'display_order' => $index + 1,
                    'seats' => ElectionPosition::capacityFor($position),
                ]);
            }

            return $election->load('positions');
        });
    }

    public function activateElection(
        Election $election,
        User $admin
    ): Election {

        $this->authorizeAdmin($admin);

        return DB::transaction(function () use ($election) {

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            if ($election->status !== Election::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'election' => 'Only draft elections can be activated.',
                ]);
            }

            if (
                ! $election->nomination_end_date ||
                now()->gte($election->nomination_end_date)
            ) {
                throw ValidationException::withMessages([
                    'election' => 'The nomination deadline has already passed.',
                ]);
            }

            $election->update([
                'status' => Election::STATUS_ACTIVE,
            ]);

            return $election;
        });
    }

    public function getEligiblePositions(
        Election $election,
        User $student
    ): array {

        if (! $student->isStudent()) {
            return [];
        }

        $activeMembership = Membership::query()
            ->where('club_id', $election->club_id)
            ->where('user_id', $student->id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->exists();

        if (! $activeMembership) {
            return [];
        }

        $assignment = ClubPositionAssignment::query()
            ->where('club_id', $election->club_id)
            ->where('user_id', $student->id)
            ->first();

        if (! $assignment) {
            return [];
        }

        $eligiblePositions = [];

        foreach (ElectionPosition::POSITIONS as $position) {

            if (
                ElectionPosition::isEligible(
                    $assignment->position,
                    $position
                )
            ) {
                $eligiblePositions[] = $position;
            }
        }

        return $eligiblePositions;
    }

    public function registerCandidate(
        Election $election,
        User $student,
        array $data
    ): Candidate {

        return DB::transaction(function () use (
            $election,
            $student,
            $data
        ) {

            Club::query()
                ->lockForUpdate()
                ->findOrFail($election->club_id);

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            if (! $election->isNominationOpen()) {
                throw ValidationException::withMessages([
                    'election' => 'Candidate registration is currently closed.',
                ]);
            }

            $this->ensureActiveMembership(
                $election->club_id,
                $student
            );

            $existingCandidate = Candidate::query()
                ->where('election_id', $election->id)
                ->where('user_id', $student->id)
                ->exists();

            if ($existingCandidate) {
                throw ValidationException::withMessages([
                    'position' => 'You have already registered as a candidate in this election.',
                ]);
            }

            $position = ElectionPosition::query()
                ->where('election_id', $election->id)
                ->findOrFail($data['election_position_id']);

            $assignment = ClubPositionAssignment::query()
                ->where('club_id', $election->club_id)
                ->where('user_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $assignment ||
                ! ElectionPosition::isEligible(
                    $assignment->position,
                    $position->name
                )
            ) {
                throw ValidationException::withMessages([
                    'position' => 'You are not eligible for this election position.',
                ]);
            }

            return Candidate::create([
                'election_id' => $election->id,
                'election_position_id' => $position->id,
                'user_id' => $student->id,
                'current_position' => $assignment->position,
                'manifesto' => $data['manifesto'] ?? null,
                'status' => Candidate::STATUS_APPROVED,
                'total_votes' => 0,
                'is_winner' => false,
                'registered_at' => now(),
            ]);
        });
    }

    public function castVote(
        Election $election,
        User $student,
        int $candidateId
    ): Ballot {

        return DB::transaction(function () use (
            $election,
            $student,
            $candidateId
        ) {

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            if (! $election->isVotingOpen()) {
                throw ValidationException::withMessages([
                    'election' => 'Voting is currently closed.',
                ]);
            }

            $this->ensureActiveMembership(
                $election->club_id,
                $student
            );

            $candidate = Candidate::query()
                ->where('election_id', $election->id)
                ->where('status', Candidate::STATUS_APPROVED)
                ->findOrFail($candidateId);

            $position = ElectionPosition::query()
                ->where('election_id', $election->id)
                ->findOrFail($candidate->election_position_id);

            $activeCandidate = Membership::query()
                ->where('club_id', $election->club_id)
                ->where('user_id', $candidate->user_id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if (! $activeCandidate) {
                throw ValidationException::withMessages([
                    'candidate' => 'This candidate is no longer an active club member.',
                ]);
            }

            $alreadyVoted = Ballot::query()
                ->where('election_position_id', $position->id)
                ->where('voter_id', $student->id)
                ->exists();

            if ($alreadyVoted) {
                throw ValidationException::withMessages([
                    'vote' => 'You have already voted for this position.',
                ]);
            }

            return Ballot::create([
                'election_id' => $election->id,
                'election_position_id' => $position->id,
                'candidate_id' => $candidate->id,
                'voter_id' => $student->id,
                'voted_at' => now(),
            ]);
        });
    }

    public function calculateResults(
        Election $election,
        User $admin
    ): array {

        $this->authorizeAdmin($admin);

        if (! $election->hasEnded()) {
            throw ValidationException::withMessages([
                'election' => 'Results cannot be calculated before voting closes.',
            ]);
        }

        if (! in_array($election->status, [
            Election::STATUS_ACTIVE,
            Election::STATUS_COMPLETED,
        ], true)) {
            throw ValidationException::withMessages([
                'election' => 'This election cannot produce results.',
            ]);
        }

        $runoffService = app(ElectionRunoffService::class);

        $results = [];

        foreach ($election->positions()->get() as $position) {

            $results[$position->id] = $runoffService
                ->calculatePositionResult($position);
        }

        return $results;
    }

    public function publishResults(
        Election $election,
        User $admin
    ): Election {

        $this->authorizeAdmin($admin);

        return DB::transaction(function () use (
            $election,
            $admin
        ) {

            Club::query()
                ->lockForUpdate()
                ->findOrFail($election->club_id);

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            if (! $election->canPublishResults()) {
                throw ValidationException::withMessages([
                    'election' => 'The election results cannot be published yet.',
                ]);
            }

            $memberships = Membership::query()
                ->where('club_id', $election->club_id)
                ->lockForUpdate()
                ->get();

            $activeMemberIds = $memberships
                ->where('status', Membership::STATUS_ACTIVE)
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $assignments = ClubPositionAssignment::query()
                ->where('club_id', $election->club_id)
                ->lockForUpdate()
                ->get();

            $results = $this->calculateResults(
                $election,
                $admin
            );

            $winningUserIds = [];

            foreach ($results as $result) {

                if ($result['runoff_pending']) {
                    throw ValidationException::withMessages([
                        'results' => 'Runoff voting for '
                            .$result['position']->name
                            .' has not finished.',
                    ]);
                }

                if ($result['has_tie']) {
                    throw ValidationException::withMessages([
                        'results' => 'A tied result exists for '
                            .$result['position']->name
                            .'. Resolve the tie before publishing.',
                    ]);
                }

                foreach ($result['winners'] as $winner) {

                    $winnerId = (int) $winner->user_id;

                    if (! in_array(
                        $winnerId,
                        $activeMemberIds,
                        true
                    )) {
                        throw ValidationException::withMessages([
                            'results' => 'A winning candidate is no longer an active club member.',
                        ]);
                    }

                    if (in_array(
                        $winnerId,
                        $winningUserIds,
                        true
                    )) {
                        throw ValidationException::withMessages([
                            'results' => 'A candidate cannot hold multiple elected positions.',
                        ]);
                    }

                    $winningUserIds[] = $winnerId;
                }
            }

            $departingAssignmentIds = [];

            foreach ($results as $result) {

                $positionName = $result['position']->name;

                $capacity = ClubPositionAssignment::capacityFor(
                    $positionName
                );

                if (
                    $capacity === null ||
                    $result['winners']->count() > $capacity
                ) {
                    throw ValidationException::withMessages([
                        'results' => 'Invalid position capacity for '
                            .$positionName.'.',
                    ]);
                }

                $remainingSeats = $capacity
                    - $result['winners']->count();

                $existingOfficers = $assignments
                    ->where('position', $positionName)
                    ->filter(function ($assignment) use (
                        $winningUserIds
                    ) {

                        return ! in_array(
                            (int) $assignment->user_id,
                            $winningUserIds,
                            true
                        );
                    });

                $activeExistingOfficers = $existingOfficers
                    ->filter(function ($assignment) use (
                        $activeMemberIds
                    ) {

                        return in_array(
                            (int) $assignment->user_id,
                            $activeMemberIds,
                            true
                        );
                    });

                if (
                    $remainingSeats > 0 &&
                    $activeExistingOfficers->count() > $remainingSeats
                ) {
                    throw ValidationException::withMessages([
                        'results' => 'The remaining seats for '
                            .$positionName
                            .' require an additional decision before publishing.',
                    ]);
                }

                foreach ($existingOfficers as $assignment) {

                    $isActive = in_array(
                        (int) $assignment->user_id,
                        $activeMemberIds,
                        true
                    );

                    if ($remainingSeats === 0 || ! $isActive) {
                        $departingAssignmentIds[] = $assignment->id;
                    }
                }
            }

            Candidate::query()
                ->where('election_id', $election->id)
                ->update([
                    'total_votes' => 0,
                    'is_winner' => false,
                ]);

            ClubPositionAssignment::query()
                ->where('club_id', $election->club_id)
                ->whereIn('id', $departingAssignmentIds)
                ->update([
                    'position' => ClubPositionAssignment::GENERAL_MEMBER,
                    'assigned_by' => $admin->id,
                    'assigned_at' => now(),
                ]);

            foreach ($results as $result) {

                foreach ($result['candidates'] as $candidate) {

                    $candidate->update([
                        'total_votes' => $candidate->ballots_count,
                    ]);
                }

                foreach ($result['winners'] as $winner) {

                    $winner->update([
                        'is_winner' => true,
                    ]);

                    ClubPositionAssignment::updateOrCreate(
                        [
                            'club_id' => $election->club_id,
                            'user_id' => $winner->user_id,
                        ],
                        [
                            'position' => $result['position']->name,
                            'assigned_by' => $admin->id,
                            'assigned_at' => now(),
                        ]
                    );
                }
            }

            $election->update([
                'status' => Election::STATUS_COMPLETED,
                'results_published' => true,
                'published_at' => now(),
                'published_by' => $admin->id,
            ]);

            return $election->fresh();
        });
    }

    public function cancelElection(
        Election $election,
        User $admin
    ): Election {

        $this->authorizeAdmin($admin);

        return DB::transaction(function () use ($election) {

            $election = Election::query()
                ->lockForUpdate()
                ->findOrFail($election->id);

            if (
                $election->results_published ||
                ! in_array($election->status, [
                    Election::STATUS_DRAFT,
                    Election::STATUS_ACTIVE,
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'election' => 'This election cannot be cancelled.',
                ]);
            }

            $election->update([
                'status' => Election::STATUS_CANCELLED,
            ]);

            return $election;
        });
    }
}
