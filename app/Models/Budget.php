<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'created_by',
        'notes', 'status', 'submitted_at',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }

    public function getTotalCentsAttribute(): int
    {
        $cents = ($this->relationLoaded('items') ? $this->items : $this->items()->get())->sum(fn ($item) => $item->total_cents);

        return $cents;
    }

    public function getTotalAmountAttribute(): string
    {
        return BudgetItem::decimalFromCents($this->total_cents);
    }
}
