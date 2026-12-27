<?php

namespace App\Services;

use App\Models\Event;
use App\Models\ExpenseClaim;
use App\Models\Reimbursement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * @param  array{description: string, amount: numeric-string|float|int, expense_date: string, receipt_reference?: ?string}  $data
     */
    public function submit(Event $event, User $organizer, array $data): ExpenseClaim
    {
        Gate::forUser($organizer)->authorize('create', [ExpenseClaim::class, $event]);

        $path = isset($data['receipt']) ? $data['receipt']->store('expense-receipts', 'local') : null;
        try {
            return ExpenseClaim::query()->create([
                'receipt_path' => $path,
                'event_id' => $event->id,
                'user_id' => $organizer->id,
                'description' => $data['description'],
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
                'receipt_reference' => $data['receipt_reference'] ?? null,
                'status' => ExpenseClaim::STATUS_PENDING,
            ]);
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function review(ExpenseClaim $claim, User $admin, string $decision, ?string $comment): ExpenseClaim
    {
        return DB::transaction(function () use ($claim, $admin, $decision, $comment): ExpenseClaim {
            $locked = ExpenseClaim::query()->lockForUpdate()->findOrFail($claim->id);
            Gate::forUser($admin)->authorize('review', $locked);

            if ($locked->status !== ExpenseClaim::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'Only pending claims can be reviewed.',
                ]);
            }

            $locked->update([
                'status' => $decision === 'approved' ? ExpenseClaim::STATUS_APPROVED : ExpenseClaim::STATUS_REJECTED,
                'review_comment' => $comment,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $locked;
        });
    }

    /**
     * @param  array{method: string, reference?: ?string}  $data
     */
    public function reimburse(ExpenseClaim $claim, User $admin, array $data): Reimbursement
    {
        return DB::transaction(function () use ($claim, $admin, $data): Reimbursement {
            $locked = ExpenseClaim::query()->lockForUpdate()->findOrFail($claim->id);
            Gate::forUser($admin)->authorize('reimburse', $locked);

            if ($locked->status !== ExpenseClaim::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'method' => 'Only approved claims can be marked as reimbursed.',
                ]);
            }

            $reimbursement = Reimbursement::query()->create([
                'expense_claim_id' => $locked->id,
                'amount' => $locked->amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_by' => $admin->id,
                'paid_at' => now(),
            ]);

            $locked->update(['status' => ExpenseClaim::STATUS_REIMBURSED]);

            return $reimbursement;
        });
    }
}
