<?php

namespace App\Services;

use App\Models\Club;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MembershipService
{
    public function __construct(
        private AuditService $auditService
    ) {}

    public function submitApplication(User $student, array $data): Membership
    {
        try {
            return DB::transaction(function () use ($student, $data) {

                $student = User::query()
                    ->lockForUpdate()
                    ->findOrFail($student->id);

                $existing = Membership::query()
                    ->where('club_id', $data['club_id'])
                    ->where('user_id', $student->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    throw ValidationException::withMessages([
                        'club_id' => 'You already have a membership record for this club.',
                    ]);
                }

                if ($student->canEditStudentName()) {
                    $name = trim($data['name'] ?? '');

                    if (
                        $name === '' ||
                        preg_match('/^student\s*\d+$/i', $name) === 1
                    ) {
                        throw ValidationException::withMessages([
                            'name' => 'Please enter your actual full name.',
                        ]);
                    }

                    $student->name = $name;
                }

                if (! $student->hasStudentProfile()) {

                    $studentId = strtoupper(trim(
                        $data['student_id'] ?? ''
                    ));

                    if ($studentId === '') {
                        throw ValidationException::withMessages([
                            'student_id' => 'Please enter your student ID.',
                        ]);
                    }

                    if (
                        filled($student->student_id) &&
                        $student->student_id !== $studentId
                    ) {
                        throw ValidationException::withMessages([
                            'student_id' => 'Your registered student ID cannot be changed.',
                        ]);
                    }

                    $idExists = User::query()
                        ->where('student_id', $studentId)
                        ->where('id', '!=', $student->id)
                        ->exists();

                    if ($idExists) {
                        throw ValidationException::withMessages([
                            'student_id' => 'This student ID is already registered to another student account.',
                        ]);
                    }

                    $student->student_id = $studentId;
                    $student->department = trim($data['department']);
                    $student->semester = trim($data['semester']);

                } else {

                    $student->semester = trim(
                        $data['semester'] ?? $student->semester
                    );
                }

                $student->save();

                $membership = Membership::create([
                    'club_id' => $data['club_id'],
                    'user_id' => $student->id,
                    'student_id' => $student->student_id,
                    'department' => $student->department,
                    'semester' => $student->semester,
                    'application_message' => $data['application_message'] ?? null,
                    'status' => Membership::STATUS_PENDING,
                    'applied_at' => now(),
                    'invited_by' => null,
                    'invited_at' => null,
                    'joined_at' => null,
                    'ended_at' => null,
                    'status_reason' => null,
                ]);

                $this->auditService->record(
                    $student,
                    $membership,
                    null,
                    Membership::STATUS_PENDING,
                    'Membership application submitted.'
                );

                return $membership;
            });

        } catch (UniqueConstraintViolationException $exception) {

            if (
                Membership::query()
                    ->where('club_id', $data['club_id'])
                    ->where('user_id', $student->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'club_id' => 'You have already applied to this club.',
                ]);
            }

            if (
                isset($data['student_id']) &&
                User::query()
                    ->where(
                        'student_id',
                        strtoupper(trim($data['student_id']))
                    )
                    ->where('id', '!=', $student->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'student_id' => 'This student ID is already registered to another student account.',
                ]);
            }

            throw $exception;
        }
    }

    public function inviteStudent(
        Club $club,
        User $student,
        User $actor
    ): Membership {

        return DB::transaction(function () use ($club, $student, $actor) {

            $student = User::query()
                ->lockForUpdate()
                ->findOrFail($student->id);

            $membership = Membership::query()
                ->where('club_id', $club->id)
                ->where('user_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($membership && in_array($membership->status, [
                Membership::STATUS_ACTIVE,
                Membership::STATUS_GRADUATED,
            ], true)) {
                throw ValidationException::withMessages([
                    'user_id' => 'This student already has an active or graduated membership.',
                ]);
            }

            $fromState = $membership?->status;

            $attributes = [
                'club_id' => $club->id,
                'user_id' => $student->id,
                'invited_by' => $actor->id,
                'status' => Membership::STATUS_INVITED,
                'invited_at' => now(),
                'status_reason' => null,
                'ended_at' => null,
            ];

            if ($student->hasStudentProfile()) {
                $attributes['student_id'] = $student->student_id;
                $attributes['department'] = $student->department;
                $attributes['semester'] = $student->semester;
            }

            if ($membership) {
                $membership->update($attributes);
            } else {
                $membership = Membership::create($attributes);
            }

            $this->auditService->record(
                $actor,
                $membership,
                $fromState,
                Membership::STATUS_INVITED,
                'Student invited to join the club.'
            );

            return $membership;
        });
    }

    public function changeStatus(
        Membership $membership,
        User $actor,
        string $newStatus,
        ?string $reason = null
    ): Membership {

        return DB::transaction(function () use (
            $membership,
            $actor,
            $newStatus,
            $reason
        ) {

            $membership = Membership::query()
                ->lockForUpdate()
                ->findOrFail($membership->id);

            $ability = match ($newStatus) {
                Membership::STATUS_ACTIVE => match ($membership->status) {
                    Membership::STATUS_INVITED => 'acceptInvitation',
                    Membership::STATUS_PENDING => 'approve',
                    default => 'reactivate',
                },
                Membership::STATUS_REJECTED => 'reject',
                Membership::STATUS_INACTIVE => 'deactivate',
                Membership::STATUS_GRADUATED => 'graduate',
                default => abort(422),
            };
            Gate::forUser($actor)->authorize($ability, $membership);
            $fromState = $membership->status;

            $membership->status = $newStatus;
            $membership->status_reason = $reason;

            if ($newStatus === Membership::STATUS_ACTIVE) {
                $membership->joined_at ??= now();
                $membership->ended_at = null;
            }

            if (in_array($newStatus, [
                Membership::STATUS_INACTIVE,
                Membership::STATUS_GRADUATED,
                Membership::STATUS_REJECTED,
            ], true)) {
                $membership->ended_at = now();
            }

            $membership->save();

            $this->auditService->record(
                $actor,
                $membership,
                $fromState,
                $newStatus,
                $reason
            );

            return $membership;
        });
    }
}
