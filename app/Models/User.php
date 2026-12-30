<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\RoutesNotifications;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, RoutesNotifications;

    public const ROLE_STUDENT = 'student';

    public const ROLE_ADMIN = 'admin';

    public const ROLES = [self::ROLE_STUDENT, self::ROLE_ADMIN];

    /** The schema has no remember_token column, so "remember me" tokens are disabled. */
    protected $rememberTokenName = '';

    /** role and is_active are deliberately not mass assignable. */
    protected $fillable = ['name', 'email', 'password', 'profile_photo', 'bio'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /* ---------- Relationships ---------- */

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'user_skill_listings')
            ->withPivot(['id', 'proficiency_level', 'listing_type', 'status', 'title'])
            ->withTimestamps()
            ->distinct();
    }

    /** Skills the user can teach (any proficiency except "learning"). */
    public function knownSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('listing_type', UserSkillListing::TYPE_OFFER);
    }

    /** Skills the user wants to learn. */
    public function wantedSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('listing_type', UserSkillListing::TYPE_REQUEST);
    }

    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkillListing::class);
    }

    public function userSkillListings(): HasMany
    {
        return $this->hasMany(UserSkillListing::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(UserSkillListing::class)->orderBy('day_of_week')->orderBy('start_time');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(UserSkillListing::class);
    }

    public function sentExchanges(): HasMany
    {
        return $this->hasMany(Exchange::class, 'requester_id');
    }

    public function receivedExchanges(): HasMany
    {
        return $this->hasMany(Exchange::class, 'recipient_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function reviewsWritten(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function latestReviewReceived(): HasOne
    {
        return $this->hasOne(Review::class, 'reviewee_id')->latestOfMany();
    }

    public function reportsFiled(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function roadmaps(): HasMany
    {
        return $this->hasMany(AiRoadmap::class);
    }

    /** Custom notifications table keyed by user_id (not Laravel's polymorphic one). */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->latest('id');
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function creditRequests(): HasMany
    {
        return $this->hasMany(CreditRequest::class);
    }

    public function creditSystemEntries(): HasMany
    {
        return $this->hasMany(CreditSystem::class);
    }

    public function unreadNotifications(): HasMany
    {
        return $this->notifications()->whereNull('read_at');
    }

    public function paymentsAsPayer(): HasMany
    {
        return $this->hasMany(Payment::class, 'payer_id');
    }

    public function paymentsAsReceiver(): HasMany
    {
        return $this->hasMany(Payment::class, 'receiver_id');
    }

    public function hasPaymentHistory(): bool
    {
        return $this->paymentsAsPayer()->exists() || $this->paymentsAsReceiver()->exists();
    }

    /* ---------- Helpers ---------- */

    /** Every exchange where the user is requester or recipient. */
    public function exchanges(): Builder
    {
        return Exchange::query()->involving($this);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->filter()->take(2)
            ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('') ?: 'S';
    }

    public function photoUrl(): ?string
    {
        return $this->profile_photo ? url('storage/'.$this->profile_photo) : null;
    }

    public function averageRating(): ?float
    {
        $avg = $this->reviews_received_avg_rating ?? $this->reviewsReceived()->avg('rating');

        return $avg ? round((float) $avg, 1) : null;
    }

    public function scopeStudents(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_STUDENT);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
