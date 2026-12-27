<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemberDues extends Model
{
    use HasFactory;

    protected $table = 'member_dues';

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'dues_charge_id',
        'membership_id',
        'amount',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function charge(): BelongsTo
    {
        return $this->belongsTo(
            DuesCharge::class,
            'dues_charge_id'
        );
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(
            PaymentRecord::class,
            'member_dues_id'
        );
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_UNPAID
            && $this->charge?->due_date !== null
            && $this->charge->due_date->lt(today());
    }

    public function displayStatus(): string
    {
        if ($this->isPaid()) {
            return 'Paid';
        }

        if ($this->isPending()) {
            return 'Pending Verification';
        }

        if ($this->isOverdue()) {
            return 'Overdue';
        }

        return 'Unpaid';
    }
}
