<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property string $currency
 * @property string $status
 * @property string $admin_review_status
 */
class Payment extends Model
{
    public const PENDING = 'pending';
    public const PROCESSING = 'processing';
    public const PAID = 'paid';
    public const COMPLETED = 'completed';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';
    public const REFUNDED = 'refunded';
    public const PARTIALLY_REFUNDED = 'partially_refunded';
    public const STATUSES = [self::PENDING, self::PROCESSING, self::PAID, self::COMPLETED, self::FAILED, self::EXPIRED, self::REFUNDED, self::PARTIALLY_REFUNDED];
    public const ADMIN_PENDING = 'pending';
    public const ADMIN_APPROVED = 'approved';
    public const ADMIN_REJECTED = 'rejected';
    public const REFUND_NOT_REQUESTED = 'not_requested';
    public const REFUND_PENDING = 'pending';
    public const REFUND_SUCCEEDED = 'succeeded';
    public const REFUND_FAILED = 'failed';

    protected $fillable = [
        'payer_id', 'receiver_id', 'exchange_id', 'exchange_session_id', 'amount', 'currency',
        'payment_method', 'payment_provider', 'transaction_id', 'status',
        'paid_at', 'description', 'metadata', 'stripe_checkout_session_id',
        'stripe_payment_intent_id', 'stripe_refund_id', 'admin_review_status',
        'refund_status', 'admin_id', 'rejection_reason', 'approved_at', 'rejected_at', 'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'paid_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'refunded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function setStatusAttribute(string $status): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Choose a valid payment status.']);
        }

        $this->attributes['status'] = $status;
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function exchangeSession(): BelongsTo
    {
        return $this->belongsTo(ExchangeSession::class);
    }

    public function exchange(): BelongsTo
    {
        return $this->belongsTo(Exchange::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function isVerifiedForExchange(): bool
    {
        return \in_array($this->status, [self::PAID, self::COMPLETED], true)
            && $this->admin_review_status === self::ADMIN_APPROVED;
    }
}
