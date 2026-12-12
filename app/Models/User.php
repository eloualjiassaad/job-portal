<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_CANDIDATE = 'candidate';

    public const ROLE_RECRUITER = 'recruiter';

    public const ROLE_ADMIN = 'admin';

    /**
     * @var list<string>
     */
    public const ROLES = [
        self::ROLE_CANDIDATE,
        self::ROLE_RECRUITER,
        self::ROLE_ADMIN,
    ];

    /**
     * @var array<string, bool>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'role',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function candidateProfile(): HasOne
    {
        return $this->hasOne(CandidateProfile::class);
    }

    public function candidateProfileOrCreate(): CandidateProfile
    {
        return $this->candidateProfile()->firstOrCreate();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function isCandidate(): bool
    {
        return $this->role === self::ROLE_CANDIDATE;
    }

    public function isRecruiter(): bool
    {
        return $this->role === self::ROLE_RECRUITER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    public function hasApplicationsForCompanyOffers(): bool
    {
        return $this->company?->jobOffers()->whereHas('applications')->exists() ?? false;
    }

    public function roleLabel(): string
    {
        return self::roleLabelFor($this->role);
    }

    public static function roleLabelFor(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => 'Administrateur',
            self::ROLE_RECRUITER => 'Recruteur',
            default => 'Candidat',
        };
    }
}
