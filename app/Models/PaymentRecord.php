<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRecord extends Model
{
    use HasFactory;

    protected $table = 'payment_records';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const METHODS = [
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'bank_transfer' => 'Bank Transfer',
        'cash' => 'Cash',
    ];

    protected $fillable = [
        'member_dues_id',
        'submitted_by',
        'reviewed_by',
        'amount',
        'method',
        'transaction_reference',
        'payment_date',
        'payment_note',
        'status',
        'review_note',
        'submitted_at',
        'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function memberDues(): BelongsTo
    {
        return $this->belongsTo(
            MemberDues::class,
            'member_dues_id'
        );
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'submitted_by'
        );
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by'
        );
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? ucfirst($this->method);
    }

    public function receiptNumber(): ?string
    {
        if (!$this->isApproved()) {
            return null;
        }

        return 'CLP-' . str_pad(
            (string) $this->id,
            8,
            '0',
            STR_PAD_LEFT
        );
    }
}
