<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password', 'student_id', 'department', 'semester'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'member'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public const ROLE_STUDENT = 'student';

    public const ROLE_UNIVERSITY_ADMIN = 'university_admin';

    public function isStudent(): bool
    {
        return ! $this->isAdmin();
    }

    public function isUniversityAdmin(): bool
    {
        return $this->isAdmin();
    }

    public function hasStudentProfile(): bool
    {
        return filled($this->student_id)
            && filled($this->department)
            && filled($this->semester);
    }

    public function hasDefaultStudentName(): bool
    {
        return blank($this->name)
            || preg_match('/^student\s*\d+$/i', trim($this->name)) === 1;
    }

    public function canEditStudentName(): bool
    {
        return ! $this->hasStudentProfile()
            || $this->hasDefaultStudentName();
    }

    public function clubRoles(): HasMany
    {
        return $this->hasMany(ClubRole::class);
    }

    public function clubs(): BelongsToMany
    {
        return $this->belongsToMany(Club::class, 'club_roles')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'university_admin'], true) || $this->system_role === self::ROLE_UNIVERSITY_ADMIN;
    }

    public function isOrganizer(): bool
    {
        return $this->role === 'organizer';
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    public function isMember(): bool
    {
        return ! $this->isAdmin() && ! $this->isOrganizer();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function hasClubRole(int $clubId, array $roles = ['officer', 'president', 'secretary', 'treasurer', 'organizer']): bool
    {
        return $this->clubRoles()->where('club_id', $clubId)->whereIn('role', $roles)->exists()
            || ClubPositionAssignment::query()->where('club_id', $clubId)->where('user_id', $this->id)
                ->whereIn(DB::raw('LOWER(position)'), $roles)->exists();
    }

    public function managedClubIds(array $roles = ['officer', 'president', 'secretary', 'treasurer', 'organizer']): array
    {
        return $this->clubRoles()->whereIn('role', $roles)->pluck('club_id')
            ->merge(ClubPositionAssignment::query()->where('user_id', $this->id)
                ->whereIn(DB::raw('LOWER(position)'), $roles)->pluck('club_id'))->unique()->all();
    }

    public function canManageClub(int $clubId): bool
    {
        return $this->isAdmin() || $this->hasClubRole($clubId);
    }

    public function canManageDues(int $clubId): bool
    {
        return $this->isAdmin() || $this->hasClubRole($clubId, ['treasurer', 'president']);
    }
}
