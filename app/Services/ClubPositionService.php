<?php

namespace App\Services;

use App\Models\Club;
use App\Models\ClubPositionAssignment;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClubPositionService
{

    public function assignInitialPosition(
        Club $club,
        User $member,
        User $actor,
        string $position
    ): ClubPositionAssignment {

        return DB::transaction(function () use (
            $club,
            $member,
            $actor,
            $position
        ) {


            Club::query()
                ->whereKey($club->id)
                ->lockForUpdate()
                ->firstOrFail();


            if (!in_array($position, ClubPositionAssignment::POSITIONS, true)) {
                throw ValidationException::withMessages([
                    'position' => 'Please select a valid club position.',
                ]);
            }


            $membership = Membership::query()
                ->where('club_id', $club->id)
                ->where('user_id', $member->id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if (!$membership) {
                throw ValidationException::withMessages([
                    'user_id' => 'Only active club members can receive a position.',
                ]);
            }

            // Prevent a member from receiving multiple positions.
            $existingAssignment = ClubPositionAssignment::query()
                ->where('club_id', $club->id)
                ->where('user_id', $member->id)
                ->first();

            if ($existingAssignment) {
                throw ValidationException::withMessages([
                    'user_id' => 'This member already has a club position.',
                ]);
            }


            $capacity = ClubPositionAssignment::capacityFor($position);

            if ($capacity !== null) {
                $currentCount = ClubPositionAssignment::query()
                    ->where('club_id', $club->id)
                    ->where('position', $position)
                    ->count();

                if ($currentCount >= $capacity) {
                    throw ValidationException::withMessages([
                        'position' => "The {$position} position is already full.",
                    ]);
                }
            }


            return ClubPositionAssignment::create([
                'club_id' => $club->id,
                'user_id' => $member->id,
                'position' => $position,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
            ]);
        });
    }


    public function getPositionSummary(Club $club): array
    {
        $summary = [];

        foreach (ClubPositionAssignment::POSITIONS as $position) {
            $capacity = ClubPositionAssignment::capacityFor($position);

            $count = ClubPositionAssignment::query()
                ->where('club_id', $club->id)
                ->where('position', $position)
                ->count();

            $summary[$position] = [
                'assigned' => $count,
                'capacity' => $capacity,
                'remaining' => $capacity === null
                    ? null
                    : max(0, $capacity - $count),
                'is_full' => $capacity !== null && $count >= $capacity,
            ];
        }

        return $summary;
    }


    public function getUnassignedMembers(Club $club)
    {
        return Membership::query()
            ->with('user')
            ->where('club_id', $club->id)
            ->where('status', Membership::STATUS_ACTIVE)
            ->whereNotIn('user_id', function ($query) use ($club) {
                $query->select('user_id')
                    ->from('club_position_assignments')
                    ->where('club_id', $club->id);
            })
            ->get();
    }
}
