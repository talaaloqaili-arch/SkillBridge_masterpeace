<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exchange extends Model
{
    use HasFactory;

    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const REJECTED = self::CANCELLED;

    public const PENDING_ADMIN_REVIEW = 'pending_admin_review';

    public const APPROVED = 'approved';

    public const STATUSES = [self::PENDING, self::ACTIVE, self::COMPLETED, self::CANCELLED, self::PENDING_ADMIN_REVIEW, self::APPROVED];

    protected $fillable = [
        'listing_id', 'requester_id', 'recipient_id', 'offered_skill_id',
        'message', 'status', 'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(UserSkillListing::class, 'listing_id');
    }

    public function userSkillListing(): BelongsTo
    {
        return $this->belongsTo(UserSkillListing::class, 'listing_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function offeredSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'offered_skill_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExchangeSession::class)->orderBy('scheduled_at');
    }

    public function exchangeSessions(): HasMany
    {
        return $this->hasMany(ExchangeSession::class)->orderBy('scheduled_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function payment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function paymentAllowsAcceptance(): bool
    {
        return $this->payment === null || $this->payment->isVerifiedForExchange();
    }

    public function scopeInvolving(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('recipient_id', $user->id));
    }

    public function isParticipant(?User $user): bool
    {
        return $user !== null && in_array($user->id, [$this->requester_id, $this->recipient_id], true);
    }

    public function otherParticipant(User $user): User
    {
        return $user->id === $this->requester_id ? $this->recipient : $this->requester;
    }

    public function hasStatus(string ...$statuses): bool
    {
        return in_array($this->status, $statuses, true);
    }
}
