<?php

namespace App\Policies;

use App\Models\DuesCharge;
use App\Models\MemberDues;
use App\Models\PaymentRecord;
use App\Models\User;

class DuesPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isUniversityAdmin()
            || $user->isStudent();
    }

    public function createCharge(User $user): bool
    {
        return $user->isAdmin() || $user->managedClubIds(['treasurer', 'president']) !== [];
    }

    public function viewCharge(User $user, DuesCharge $charge): bool
    {
        return $user->canManageDues($charge->club_id);
    }

    public function viewMemberDues(
        User $user,
        MemberDues $memberDues
    ): bool {

        if ($user->canManageDues($memberDues->charge->club_id)) {
            return true;
        }

        return $user->isStudent()
            && (int) $memberDues->membership?->user_id
                === (int) $user->id;
    }

    public function submitPayment(
        User $user,
        MemberDues $memberDues
    ): bool {

        return $user->isStudent()
            && (int) $memberDues->membership?->user_id
                === (int) $user->id
            && ! $memberDues->isPaid()
            && ! $memberDues->isPending();
    }

    public function viewPayment(
        User $user,
        PaymentRecord $payment
    ): bool {

        if ($user->canManageDues($payment->memberDues->charge->club_id)) {
            return true;
        }

        return $user->isStudent()
            && (int) $payment->memberDues?->membership?->user_id
                === (int) $user->id;
    }

    public function reviewPayment(
        User $user,
        PaymentRecord $payment
    ): bool {

        return $user->canManageDues($payment->memberDues->charge->club_id)
            && $payment->isPending();
    }

    public function viewReceipt(
        User $user,
        PaymentRecord $payment
    ): bool {

        return $payment->isApproved()
            && $this->viewPayment($user, $payment);
    }
}
