<?php

namespace App\Models;

use Database\Factories\JobOfferFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobOffer extends Model
{
    /** @use HasFactory<JobOfferFactory> */
    use HasFactory;

    public const CONTRACT_CDI = 'cdi';

    public const CONTRACT_CDD = 'cdd';

    public const CONTRACT_STAGE = 'stage';

    public const CONTRACT_FREELANCE = 'freelance';

    public const CONTRACT_PART_TIME = 'part_time';

    /**
     * @var list<string>
     */
    public const CONTRACT_TYPES = [
        self::CONTRACT_CDI,
        self::CONTRACT_CDD,
        self::CONTRACT_STAGE,
        self::CONTRACT_FREELANCE,
        self::CONTRACT_PART_TIME,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'category_id',
        'title',
        'description',
        'required_skills',
        'contract_type',
        'salary',
        'location',
        'application_deadline',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'application_deadline' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'category_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function applicationForCandidate(User $candidate): ?Application
    {
        return $this->applications()
            ->where('user_id', $candidate->id)
            ->first();
    }

    public function contractTypeLabel(): string
    {
        return self::contractLabel($this->contract_type);
    }

    public static function contractLabel(string $contractType): string
    {
        return match ($contractType) {
            self::CONTRACT_CDI => 'CDI',
            self::CONTRACT_CDD => 'CDD',
            self::CONTRACT_STAGE => 'Stage',
            self::CONTRACT_FREELANCE => 'Freelance',
            self::CONTRACT_PART_TIME => 'Temps partiel',
            default => $contractType,
        };
    }

    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    public function isExpired(): bool
    {
        return $this->application_deadline->lt(now()->startOfDay());
    }

    public function isVisibleToCandidates(): bool
    {
        return $this->isPublished()
            && $this->company !== null
            && $this->company->isApproved();
    }

    public function publicationStatusLabel(): string
    {
        if (! $this->isPublished()) {
            return 'Dépubliée';
        }

        return $this->isVisibleToCandidates() ? 'Publiée' : 'Non visible';
    }

    public function publicationStatusBadgeClass(): string
    {
        if (! $this->isPublished()) {
            return 'text-bg-secondary';
        }

        return $this->isVisibleToCandidates() ? 'text-bg-success' : 'text-bg-warning';
    }

    /**
     * @param  Builder<JobOffer>  $query
     * @return Builder<JobOffer>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->whereHas('company', fn (Builder $company) => $company->approved());
    }
}
