<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'name',
    'email',
    'password',
    'student_id',
    'department',
    'semester'
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_STUDENT = 'student';

    public const ROLE_UNIVERSITY_ADMIN = 'university_admin';

    public function isStudent(): bool
    {
        return $this->system_role === self::ROLE_STUDENT;
    }

    public function isUniversityAdmin(): bool
    {
        return $this->system_role === self::ROLE_UNIVERSITY_ADMIN;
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
        return !$this->hasStudentProfile()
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

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
