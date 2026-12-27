<?php

namespace App\Services;

use App\Models\Club;
use App\Models\DuesCharge;
use App\Models\MemberDues;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DuesService
{
    public function __construct(
        private AuditService $auditService
    ) {
    }

    private function authorizeAdmin(User $admin): void
    {
        abort_unless($admin->isUniversityAdmin(), 403);
    }

    public function createCharge(
        User $admin,
        array $data
    ): DuesCharge {

        abort_unless($admin->canManageDues((int) $data['club_id']), 403);

        return DB::transaction(function () use ($admin, $data) {

            $club = Club::query()
                ->lockForUpdate()
                ->findOrFail($data['club_id']);

            $memberships = Membership::query()
                ->where('club_id', $club->id)
                ->where('status', Membership::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            if ($memberships->isEmpty()) {
                throw ValidationException::withMessages([
                    'club_id' => 'This club has no active members.',
                ]);
            }

            if (!array_key_exists($data['type'], DuesCharge::TYPES)) {
                throw ValidationException::withMessages([
                    'type' => 'Please select a valid fee type.',
                ]);
            }

            $charge = DuesCharge::create([
                'club_id' => $club->id,
                'created_by' => $admin->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'due_date' => $data['due_date'],
            ]);

            foreach ($memberships as $membership) {

                MemberDues::create([
                    'dues_charge_id' => $charge->id,
                    'membership_id' => $membership->id,
                    'amount' => $charge->amount,
                    'status' => MemberDues::STATUS_UNPAID,
                    'paid_at' => null,
                ]);
            }

            $this->auditService->record(
                $admin,
                $charge,
                null,
                'created',
                'Club fee created and assigned to active members.'
            );

            return $charge->load('club', 'memberDues');
        });
    }

    public function submitPayment(
        MemberDues $memberDues,
        User $student,
        array $data
    ): PaymentRecord {

        abort_unless($student->isStudent(), 403);

        $method = $data['method'];

        if (!array_key_exists($method, PaymentRecord::METHODS)) {
            throw ValidationException::withMessages([
                'method' => 'Please select a valid payment method.',
            ]);
        }

        $reference = strtoupper(
            trim($data['transaction_reference'] ?? '')
        );

        if ($method !== 'cash' && $reference === '') {
            throw ValidationException::withMessages([
                'transaction_reference' => 'Please enter your transaction reference.',
            ]);
        }

        $reference = $method === 'cash'
            ? null
            : $reference;

        try {

            return DB::transaction(function () use (
                $memberDues,
                $student,
                $data,
                $method,
                $reference
            ) {

                $memberDues = MemberDues::query()
                    ->lockForUpdate()
                    ->findOrFail($memberDues->id);

                $membership = Membership::query()
                    ->findOrFail($memberDues->membership_id);

                abort_unless(
                    (int) $membership->user_id === (int) $student->id,
                    403
                );

                if ($memberDues->isPaid()) {
                    throw ValidationException::withMessages([
                        'payment' => 'This fee has already been paid.',
                    ]);
                }

                $pendingPayment = PaymentRecord::query()
                    ->where('member_dues_id', $memberDues->id)
                    ->where('status', PaymentRecord::STATUS_PENDING)
                    ->exists();

                if ($memberDues->isPending() || $pendingPayment) {
                    throw ValidationException::withMessages([
                        'payment' => 'A payment is already waiting for verification.',
                    ]);
                }

                if ($reference !== null) {

                    $referenceExists = PaymentRecord::query()
                        ->where('method', $method)
                        ->where('transaction_reference', $reference)
                        ->exists();

                    if ($referenceExists) {
                        throw ValidationException::withMessages([
                            'transaction_reference' => 'This transaction reference has already been recorded. Contact the administrator if a previous submission was rejected.',
                        ]);
                    }
                }

                $payment = PaymentRecord::create([
                    'member_dues_id' => $memberDues->id,
                    'submitted_by' => $student->id,
                    'amount' => $memberDues->amount,
                    'method' => $method,
                    'transaction_reference' => $reference,
                    'payment_date' => $data['payment_date'],
                    'payment_note' => $data['payment_note'] ?? null,
                    'status' => PaymentRecord::STATUS_PENDING,
                    'submitted_at' => now(),
                ]);

                $memberDues->update([
                    'status' => MemberDues::STATUS_PENDING,
                ]);

                $this->auditService->record(
                    $student,
                    $payment,
                    null,
                    PaymentRecord::STATUS_PENDING,
                    'Payment submitted for verification.'
                );

                return $payment;
            });

        } catch (UniqueConstraintViolationException $exception) {

            if (
                $reference !== null &&
                PaymentRecord::query()
                    ->where('method', $method)
                    ->where('transaction_reference', $reference)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'transaction_reference' => 'This transaction reference has already been recorded.',
                ]);
            }

            throw $exception;
        }
    }

    public function approvePayment(
        PaymentRecord $payment,
        User $admin,
        ?string $note = null
    ): PaymentRecord {

        return $this->reviewPayment(
            $payment,
            $admin,
            true,
            $note
        );
    }

    public function rejectPayment(
        PaymentRecord $payment,
        User $admin,
        string $reason
    ): PaymentRecord {

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'review_note' => 'Please provide a reason for rejecting the payment.',
            ]);
        }

        return $this->reviewPayment(
            $payment,
            $admin,
            false,
            $reason
        );
    }

    private function reviewPayment(
        PaymentRecord $payment,
        User $admin,
        bool $approved,
        ?string $note
    ): PaymentRecord {

        abort_unless($admin->canManageDues($payment->memberDues->charge->club_id), 403);

        return DB::transaction(function () use (
            $payment,
            $admin,
            $approved,
            $note
        ) {

            $memberDues = MemberDues::query()
                ->lockForUpdate()
                ->findOrFail($payment->member_dues_id);

            $payment = PaymentRecord::query()
                ->where('member_dues_id', $memberDues->id)
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (!$payment->isPending()) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment has already been reviewed.',
                ]);
            }

            if ($memberDues->isPaid()) {
                throw ValidationException::withMessages([
                    'payment' => 'This fee has already been paid.',
                ]);
            }

            if (!$memberDues->isPending()) {
                throw ValidationException::withMessages([
                    'payment' => 'The payment is not waiting for verification.',
                ]);
            }

            if (
                $approved &&
                $payment->amount !== $memberDues->amount
            ) {
                throw ValidationException::withMessages([
                    'payment' => 'The payment amount does not match the assigned fee.',
                ]);
            }

            $newStatus = $approved
                ? PaymentRecord::STATUS_APPROVED
                : PaymentRecord::STATUS_REJECTED;

            $payment->update([
                'status' => $newStatus,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            if ($approved) {

                $memberDues->update([
                    'status' => MemberDues::STATUS_PAID,
                    'paid_at' => now(),
                ]);

            } else {

                $memberDues->update([
                    'status' => MemberDues::STATUS_UNPAID,
                    'paid_at' => null,
                ]);
            }

            $this->auditService->record(
                $admin,
                $payment,
                PaymentRecord::STATUS_PENDING,
                $newStatus,
                $note
            );

            return $payment->fresh();
        });
    }

    public function getSummary(Builder $query): array
    {
        $paid = (clone $query)
            ->where('status', MemberDues::STATUS_PAID);

        $pending = (clone $query)
            ->where('status', MemberDues::STATUS_PENDING);

        $unpaid = (clone $query)
            ->where('status', MemberDues::STATUS_UNPAID);

        $overdue = (clone $unpaid)
            ->whereHas('charge', function ($chargeQuery) {

                $chargeQuery->whereDate('due_date', '<', today());

            });

        return [
            'total_fees' => (clone $query)->count(),

            'total_expected' => (clone $query)->sum('amount'),

            'total_collected' => (clone $paid)->sum('amount'),

            'total_outstanding' => (clone $query)
                ->where('status', '!=', MemberDues::STATUS_PAID)
                ->sum('amount'),

            'paid_count' => (clone $paid)->count(),

            'pending_count' => (clone $pending)->count(),

            'unpaid_count' => (clone $unpaid)->count(),

            'overdue_count' => (clone $overdue)->count(),

            'overdue_amount' => (clone $overdue)->sum('amount'),
        ];
    }
}
