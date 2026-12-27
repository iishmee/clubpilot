<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionPosition extends Model
{
    use HasFactory;

    public const PRESIDENT = 'President';

    public const DIRECTOR = 'Director';

    public const VICE_PRESIDENT = 'Vice President';

    public const ASSISTANT_DIRECTOR = 'Assistant Director';

    public const SECRETARY = 'Secretary';

    public const TREASURER = 'Treasurer';

    public const POSITIONS = [
        self::SECRETARY, self::TREASURER,
        self::PRESIDENT,
        self::DIRECTOR,
        self::VICE_PRESIDENT,
        self::ASSISTANT_DIRECTOR,
    ];

    public const SEAT_CAPACITIES = [
        self::SECRETARY => 1, self::TREASURER => 1,
        self::PRESIDENT => 1,
        self::DIRECTOR => 1,
        self::VICE_PRESIDENT => 2,
        self::ASSISTANT_DIRECTOR => 2,
    ];

    public const ELIGIBILITY = [
        self::SECRETARY => ['General Member', 'Advisor', 'Senior Executive', 'Junior Executive'],
        self::TREASURER => ['General Member', 'Advisor', 'Senior Executive', 'Junior Executive'],
        self::PRESIDENT => [
            'Director',
            'Vice President',
        ],

        self::DIRECTOR => [
            'Vice President',
            'Assistant Director',
        ],

        self::VICE_PRESIDENT => [
            'Assistant Director',
            'Advisor',
        ],

        self::ASSISTANT_DIRECTOR => [
            'Advisor',
            'Senior Executive',
        ],
    ];

    protected $fillable = [
        'election_id',
        'name',
        'description',
        'display_order',
        'seats',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'seats' => 'integer',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }

    public function winners(): HasMany
    {
        return $this->hasMany(Candidate::class)
            ->where('is_winner', true)
            ->orderByDesc('total_votes');
    }

    public static function capacityFor(string $position): int
    {
        return self::SEAT_CAPACITIES[$position] ?? 0;
    }

    public static function eligiblePositionsFor(
        string $position
    ): array {
        return self::ELIGIBILITY[$position] ?? [];
    }

    public static function isEligible(
        string $currentPosition,
        string $targetPosition
    ): bool {
        return in_array(
            $currentPosition,
            self::eligiblePositionsFor($targetPosition),
            true
        );
    }
}
