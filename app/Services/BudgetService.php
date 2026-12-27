<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    public function submit(Budget $budget, User $actor): void
    {
        DB::transaction(function () use ($budget, $actor): void {
            $locked = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            abort_unless($actor->isOrganizer() && (int) $locked->event->organizer_id === (int) $actor->id, 403);
            if (! in_array($locked->status, ['draft', 'revision_requested'], true) || ! $locked->items()->exists()) {
                throw ValidationException::withMessages(['budget' => 'Only an itemized draft or revision can be submitted.']);
            }
            $locked->update(['status' => 'submitted', 'submitted_at' => now()]);
        });
    }

    public function review(Budget $budget, User $actor, string $decision, ?string $feedback): void
    {
        abort_unless($actor->isAdmin(), 403);
        if (! in_array($decision, ['approved', 'revision_requested', 'rejected'], true) || ($decision !== 'approved' && blank($feedback))) {
            throw ValidationException::withMessages(['feedback' => 'A valid decision and revision or rejection feedback are required.']);
        }
        DB::transaction(function () use ($budget, $actor, $decision, $feedback): void {
            $locked = Budget::query()->lockForUpdate()->findOrFail($budget->id);
            abort_unless($locked->status === 'submitted', 409);
            DB::table('budget_reviews')->insert(['budget_id' => $locked->id, 'reviewer_id' => $actor->id,
                'decision' => $decision, 'feedback' => $feedback, 'created_at' => now(), 'updated_at' => now()]);
            $locked->update(['status' => $decision]);
        });
    }
}
