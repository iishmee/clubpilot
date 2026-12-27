<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClubPositionAssignment extends Model
{
    use HasFactory;

    public const PRESIDENT = 'President';

    public const DIRECTOR = 'Director';

    public const VICE_PRESIDENT = 'Vice President';

    public const ASSISTANT_DIRECTOR = 'Assistant Director';

    public const ADVISOR = 'Advisor';

    public const SENIOR_EXECUTIVE = 'Senior Executive';

    public const JUNIOR_EXECUTIVE = 'Junior Executive';

    public const GENERAL_MEMBER = 'General Member';

    public const SECRETARY = 'Secretary';

    public const TREASURER = 'Treasurer';

    public const POSITIONS = [
        self::SECRETARY, self::TREASURER,
        self::PRESIDENT,
        self::DIRECTOR,
        self::VICE_PRESIDENT,
        self::ASSISTANT_DIRECTOR,
        self::ADVISOR,
        self::SENIOR_EXECUTIVE,
        self::JUNIOR_EXECUTIVE,
        self::GENERAL_MEMBER,
    ];

    public const POSITION_CAPACITIES = [
        self::SECRETARY => 1, self::TREASURER => 1,
        self::PRESIDENT => 1,
        self::DIRECTOR => 1,
        self::VICE_PRESIDENT => 2,
        self::ASSISTANT_DIRECTOR => 2,
        self::ADVISOR => 2,
        self::SENIOR_EXECUTIVE => 5,
        self::JUNIOR_EXECUTIVE => 7,
        self::GENERAL_MEMBER => null,
    ];

    protected $fillable = [
        'club_id',
        'user_id',
        'position',
        'assigned_by',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public static function capacityFor(string $position): ?int
    {
        return self::POSITION_CAPACITIES[$position] ?? null;
    }
}
