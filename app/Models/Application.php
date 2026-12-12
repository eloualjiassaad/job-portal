<?php

namespace App\Models;

use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    public const STATUS_SENT = 'sent';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_SHORTLISTED = 'shortlisted';

    public const STATUS_INTERVIEW_SCHEDULED = 'interview_scheduled';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_SENT,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_SHORTLISTED,
        self::STATUS_INTERVIEW_SCHEDULED,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'job_offer_id',
        'cv_path',
        'cover_letter',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobOffer(): BelongsTo
    {
        return $this->belongsTo(JobOffer::class);
    }

    public function isCvDownloadableBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isCandidate()) {
            return $this->user_id === $user->id;
        }

        if ($user->isRecruiter()) {
            return $this->jobOffer?->company?->user_id === $user->id;
        }

        return false;
    }

    public function statusLabel(): string
    {
        return self::statusLabelFor($this->status);
    }

    public static function statusLabelFor(string $status): string
    {
        return match ($status) {
            self::STATUS_SENT => 'Envoyée',
            self::STATUS_UNDER_REVIEW => 'En cours d’examen',
            self::STATUS_SHORTLISTED => 'Présélectionnée',
            self::STATUS_INTERVIEW_SCHEDULED => 'Entretien planifié',
            self::STATUS_ACCEPTED => 'Acceptée',
            self::STATUS_REJECTED => 'Refusée',
            default => $status,
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_UNDER_REVIEW => 'text-bg-warning',
            self::STATUS_SHORTLISTED, self::STATUS_INTERVIEW_SCHEDULED => 'text-bg-info',
            self::STATUS_ACCEPTED => 'text-bg-success',
            self::STATUS_REJECTED => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    }
}
