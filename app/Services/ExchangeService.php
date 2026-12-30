<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\ExchangeSession;
use App\Models\ExchangeSessionAdminAction;
use App\Models\Message;
use App\Models\Review;
use App\Models\Payment;
use App\Models\SkillListing;
use App\Models\UserSkillListing;
use App\Models\User;
use App\Support\CurrencyAmount;
use App\Notifications\ExchangeRequested;
use App\Notifications\ExchangeResponded;
use App\Notifications\ExchangeStatusChanged;
use App\Notifications\NewMessage;
use App\Notifications\SessionScheduled;
use App\Notifications\SessionStatusChanged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Business rules for the exchange workflow. Authorization is done by ExchangePolicy. */
class ExchangeService
{
    public function __construct(private CreditService $credits) {}

    public function request(User $requester, SkillListing $listing, array $data): Exchange
    {
        if ($listing->user_id === $requester->id) {
            throw ValidationException::withMessages(['listing' => 'You cannot request your own listing.']);
        }
        if (! $listing->isActive()) {
            throw ValidationException::withMessages(['listing' => 'This listing is no longer accepting requests.']);
        }
        $open = $listing->exchanges()
            ->where('requester_id', $requester->id)
            ->whereIn('status', [Exchange::PENDING, Exchange::ACTIVE])
            ->exists();
        if ($open) {
            throw ValidationException::withMessages(['listing' => 'You already have an open exchange for this listing.']);
        }

        $currency = strtolower(trim((string) config('services.stripe.currency', 'usd')));
        $amount = trim((string) config('services.stripe.exchange_fee', '10.00'));
        CurrencyAmount::toMinorUnits($amount, $currency);

        $exchange = DB::transaction(function () use ($listing, $requester, $data, $currency, $amount) {
            $exchange = Exchange::create([
                'listing_id' => $listing->id,
                'requester_id' => $requester->id,
                'recipient_id' => $listing->user_id,
                'offered_skill_id' => $data['offered_skill_id'],
                'message' => $data['message'] ?? null,
                'status' => Exchange::PENDING,
            ]);

            Payment::create([
                'payer_id' => $requester->id,
                'receiver_id' => $listing->user_id,
                'exchange_id' => $exchange->id,
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'payment_provider' => 'stripe',
                'status' => Payment::PENDING,
                'admin_review_status' => Payment::ADMIN_PENDING,
                'refund_status' => Payment::REFUND_NOT_REQUESTED,
                'description' => 'Platform fee for skill exchange #'.$exchange->id,
            ]);

            return $exchange;
        });

        $exchange->load(['requester', 'recipient', 'listing']);
        $exchange->recipient->notify(new ExchangeRequested($exchange));

        return $exchange;
    }

    public function accept(Exchange $exchange): Exchange
    {
        $exchangeId = $exchange->getKey();

        return DB::transaction(function () use ($exchangeId) {
            $payment = Payment::query()
                ->where('exchange_id', $exchangeId)
                ->lockForUpdate()
                ->first();
            $lockedExchange = Exchange::query()->lockForUpdate()->findOrFail($exchangeId);

            $this->ensureStatus($lockedExchange, Exchange::PENDING);
            if ($payment && ! $payment->isVerifiedForExchange()) {
                throw ValidationException::withMessages([
                    'payment' => 'This exchange cannot be accepted until payment is confirmed and approved.',
                ]);
            }

            $lockedExchange->update(['status' => Exchange::ACTIVE, 'started_at' => now()]);
            $lockedExchange->requester->notify(new ExchangeResponded($lockedExchange));

            return $lockedExchange;
        });
    }

    public function reject(Exchange $exchange): Exchange
    {
        $this->ensureStatus($exchange, Exchange::PENDING);
        $exchange->update(['status' => Exchange::REJECTED]);
        $exchange->requester->notify(new ExchangeResponded($exchange));

        return $exchange;
    }

    public function complete(Exchange $exchange, User $actor): Exchange
    {
        $this->ensureStatus($exchange, Exchange::ACTIVE);

        DB::transaction(function () use ($exchange) {
            $hasUpcomingAcceptedSession = $exchange->sessions()
                ->where('status', ExchangeSession::ACCEPTED)
                ->where('scheduled_at', '>=', now())
                ->exists();
            if ($hasUpcomingAcceptedSession) {
                throw ValidationException::withMessages([
                    'status' => 'Complete or cancel all upcoming sessions before completing this exchange.',
                ]);
            }

            $exchange->update(['status' => Exchange::COMPLETED, 'completed_at' => now()]);
            $sessions = $exchange->sessions()
                ->whereIn('status', [ExchangeSession::PENDING, ExchangeSession::ACCEPTED])
                ->lockForUpdate()->get();
            foreach ($sessions as $session) {
                if ($session->status === ExchangeSession::PENDING) {
                    $this->credits->refundLearningSession($session);
                    $session->update(['status' => ExchangeSession::CANCELLED]);
                } else {
                    $session->update(['status' => ExchangeSession::COMPLETED]);
                }
            }
        });
        $exchange->otherParticipant($actor)->notify(new ExchangeStatusChanged($exchange, $actor));

        return $exchange;
    }

    public function cancel(Exchange $exchange, User $actor): Exchange
    {
        $this->ensureStatus($exchange, Exchange::PENDING, Exchange::ACTIVE);

        DB::transaction(function () use ($exchange) {
            $exchange->update(['status' => Exchange::CANCELLED]);
            $sessions = $exchange->sessions()->whereIn('status', [ExchangeSession::PENDING, ExchangeSession::ACCEPTED])
                ->lockForUpdate()->get();
            foreach ($sessions as $session) {
                $this->credits->refundLearningSession($session);
                $session->update(['status' => ExchangeSession::CANCELLED]);
            }
        });
        $exchange->otherParticipant($actor)->notify(new ExchangeStatusChanged($exchange, $actor));

        return $exchange;
    }

    public function requestSession(Exchange $exchange, User $learner, array $data): ExchangeSession
    {
        $session = DB::transaction(function () use ($exchange, $learner, $data) {
            $lockedExchange = Exchange::query()->lockForUpdate()->findOrFail($exchange->id);
            $this->ensureStatus($lockedExchange, Exchange::ACTIVE);
            if (! $lockedExchange->isParticipant($learner)) {
                throw ValidationException::withMessages(['session' => 'You are not part of this exchange.']);
            }

            $teacher = $lockedExchange->otherParticipant($learner);
            $this->lockScheduleParticipants($teacher->id, $learner->id);
            $this->ensureProviderOffersSkill($teacher, (int) $data['skill_id']);
            $start = Carbon::parse($data['scheduled_at']);
            $duration = (int) $data['duration_minutes'];
            $this->ensureNoScheduleConflict($teacher, $start, $duration);
            $this->ensureNoScheduleConflict($learner, $start, $duration);

            $session = $lockedExchange->sessions()->create($data + [
                'requested_by_id' => $learner->id,
                'status' => ExchangeSession::PENDING,
                'teacher_id' => $teacher->id,
                'learner_id' => $learner->id,
            ]);
            $this->credits->chargeLearningSession($learner, $session);

            return $session->load(['exchange', 'skill', 'teacher']);
        });
        $session->teacher->notify(new SessionScheduled($session));

        return $session;
    }

    public function updateSession(ExchangeSession $session, User $learner, array $data): ExchangeSession
    {
        $session = DB::transaction(function () use ($session, $learner, $data) {
            $exchange = Exchange::query()->lockForUpdate()->findOrFail($session->exchange_id);
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureStatus($exchange, Exchange::ACTIVE);
            $this->ensureSessionStatus($session, ExchangeSession::PENDING);
            if ($session->requested_by_id !== $learner->id) {
                throw ValidationException::withMessages(['session' => 'Only the learner who requested this session can edit it.']);
            }

            $this->lockScheduleParticipants($session->teacher_id, $session->learner_id);
            $teacher = User::query()->findOrFail($session->teacher_id);
            $this->ensureProviderOffersSkill($teacher, (int) $data['skill_id']);
            $start = Carbon::parse($data['scheduled_at']);
            $duration = (int) $data['duration_minutes'];
            $this->ensureNoScheduleConflict($teacher, $start, $duration);
            $this->ensureNoScheduleConflict($learner, $start, $duration);
            $session->update($data);

            return $session->load(['exchange', 'skill', 'teacher']);
        });
        $session->teacher->notify(new SessionScheduled($session, updated: true));

        return $session;
    }

    public function acceptSession(ExchangeSession $session, User $teacher): ExchangeSession
    {
        $session = DB::transaction(function () use ($session, $teacher) {
            $exchange = Exchange::query()->lockForUpdate()->findOrFail($session->exchange_id);
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureStatus($exchange, Exchange::ACTIVE);
            $this->ensureSessionStatus($session, ExchangeSession::PENDING);
            if ($session->teacher_id !== $teacher->id || $session->requested_by_id === $teacher->id) {
                throw ValidationException::withMessages(['session' => 'Only the skill provider can accept this request.']);
            }
            if (! $session->scheduled_at->isFuture()) {
                throw ValidationException::withMessages(['scheduled_at' => 'The proposed session time has passed.']);
            }

            $this->lockScheduleParticipants($session->teacher_id, $session->learner_id);
            $this->ensureNoScheduleConflict($teacher, $session->scheduled_at, $session->duration_minutes);
            $this->ensureProviderOffersSkill($teacher, $session->skill_id);
            $learner = User::query()->findOrFail($session->learner_id);
            $this->ensureNoScheduleConflict($learner, $session->scheduled_at, $session->duration_minutes);
            $session->update(['status' => ExchangeSession::ACCEPTED]);

            return $session->load(['exchange', 'skill', 'learner']);
        });
        $session->learner->notify(new SessionStatusChanged($session));

        return $session;
    }

    public function rejectSession(ExchangeSession $session, User $teacher): ExchangeSession
    {
        $session = DB::transaction(function () use ($session, $teacher) {
            Exchange::query()->lockForUpdate()->findOrFail($session->exchange_id);
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureSessionStatus($session, ExchangeSession::PENDING);
            if ($session->teacher_id !== $teacher->id || $session->requested_by_id === $teacher->id) {
                throw ValidationException::withMessages(['session' => 'Only the skill provider can reject this request.']);
            }

            $this->credits->refundLearningSession($session);
            $session->update(['status' => ExchangeSession::REJECTED]);

            return $session->load(['exchange', 'skill', 'learner']);
        });
        $session->learner->notify(new SessionStatusChanged($session));

        return $session;
    }

    public function cancelSession(ExchangeSession $session, User $actor): void
    {
        $session = DB::transaction(function () use ($session, $actor) {
            $exchange = Exchange::query()->lockForUpdate()->findOrFail($session->exchange_id);
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureStatus($exchange, Exchange::ACTIVE);
            $this->ensureSessionStatus($session, ExchangeSession::PENDING, ExchangeSession::ACCEPTED);
            if (! $exchange->isParticipant($actor)
                || ($session->status === ExchangeSession::PENDING && $session->requested_by_id !== $actor->id)
                || ($session->status === ExchangeSession::ACCEPTED && ! $session->scheduled_at->isFuture())) {
                throw ValidationException::withMessages(['session' => 'You cannot cancel this session now.']);
            }

            $this->credits->refundLearningSession($session);
            $session->update(['status' => ExchangeSession::CANCELLED]);

            return $session->load(['exchange', 'skill', 'teacher', 'learner']);
        });
        $session->exchange->otherParticipant($actor)->notify(new SessionStatusChanged($session));
    }

    public function completeSession(ExchangeSession $session, User $actor): void
    {
        $session = DB::transaction(function () use ($session, $actor) {
            $exchange = Exchange::query()->lockForUpdate()->findOrFail($session->exchange_id);
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->ensureStatus($exchange, Exchange::ACTIVE);
            $this->ensureSessionStatus($session, ExchangeSession::ACCEPTED);
            if (! $exchange->isParticipant($actor) || $session->scheduled_at->isFuture()) {
                throw ValidationException::withMessages(['session' => 'This session cannot be completed before it starts.']);
            }

            $session->update(['status' => ExchangeSession::COMPLETED]);

            return $session->load(['exchange', 'skill', 'teacher', 'learner']);
        });
        $session->exchange->otherParticipant($actor)->notify(new SessionStatusChanged($session));
    }

    public function adminUpdateSession(User $admin, ExchangeSession $session, string $nextStatus, string $reason): ExchangeSession
    {
        $session = DB::transaction(function () use ($admin, $session, $nextStatus, $reason) {
            $exchange = Exchange::query()->lockForUpdate()->findOrFail($session->exchange_id);
            $session = ExchangeSession::query()->lockForUpdate()->findOrFail($session->id);
            $allowed = match ($session->status) {
                ExchangeSession::PENDING => [ExchangeSession::ACCEPTED, ExchangeSession::REJECTED, ExchangeSession::CANCELLED],
                ExchangeSession::ACCEPTED => [ExchangeSession::CANCELLED, ExchangeSession::COMPLETED],
                default => [],
            };
            if (! in_array($nextStatus, $allowed, true)) {
                throw ValidationException::withMessages(['status' => 'This administrative status change is not allowed.']);
            }

            if ($nextStatus === ExchangeSession::ACCEPTED) {
                $this->ensureStatus($exchange, Exchange::ACTIVE);
                if (! $session->scheduled_at->isFuture()) {
                    throw ValidationException::withMessages(['scheduled_at' => 'The proposed session time has passed.']);
                }
                $this->lockScheduleParticipants($session->teacher_id, $session->learner_id);
                $teacher = User::query()->findOrFail($session->teacher_id);
                $learner = User::query()->findOrFail($session->learner_id);
                $this->ensureNoScheduleConflict($teacher, $session->scheduled_at, $session->duration_minutes);
                $this->ensureNoScheduleConflict($learner, $session->scheduled_at, $session->duration_minutes);
                $this->ensureProviderOffersSkill($teacher, $session->skill_id);
            }
            if ($nextStatus === ExchangeSession::COMPLETED && $session->scheduled_at->isFuture()) {
                throw ValidationException::withMessages(['scheduled_at' => 'A session cannot be completed before it starts.']);
            }
            if (in_array($nextStatus, [ExchangeSession::REJECTED, ExchangeSession::CANCELLED], true)) {
                $this->credits->refundLearningSession($session);
            }

            $fromStatus = $session->status;
            $session->update(['status' => $nextStatus]);
            ExchangeSessionAdminAction::create([
                'exchange_session_id' => $session->id,
                'admin_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => $nextStatus,
                'reason' => $reason,
            ]);

            return $session->load(['exchange', 'skill', 'teacher', 'learner']);
        });

        $this->notifySessionParticipants($session);

        return $session;
    }

    private function ensureProviderOffersSkill(User $teacher, int $skillId): void
    {
        if (! $teacher->is_active || $teacher->role !== User::ROLE_STUDENT) {
            throw ValidationException::withMessages([
                'skill_id' => 'This student is not currently available to teach.',
            ]);
        }

        $offersSkill = UserSkillListing::query()
            ->where('user_id', $teacher->id)
            ->where('skill_id', $skillId)
            ->where('status', UserSkillListing::STATUS_ACTIVE)
            ->where('listing_type', UserSkillListing::TYPE_OFFER)
            ->exists();

        if (! $offersSkill) {
            throw ValidationException::withMessages([
                'skill_id' => 'Choose an active skill offered by the other student.',
            ]);
        }
    }

    private function ensureNoScheduleConflict(User $participant, Carbon $start, int $duration, ?int $exceptSessionId = null): void
    {
        $end = $start->copy()->addMinutes($duration);
        $earliestPossibleOverlap = $start->copy()->subMinutes(480);
        $sessions = ExchangeSession::query()
            ->where('status', ExchangeSession::ACCEPTED)
            ->where(fn ($query) => $query->where('teacher_id', $participant->id)
                ->orWhere('learner_id', $participant->id))
            ->where('scheduled_at', '<', $end)
            ->where('scheduled_at', '>=', $earliestPossibleOverlap)
            ->when($exceptSessionId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->lockForUpdate()
            ->get(['id', 'scheduled_at', 'duration_minutes']);

        $conflicts = $sessions->contains(function (ExchangeSession $existing) use ($start, $end) {
            $existingEnd = $existing->scheduled_at->copy()->addMinutes($existing->duration_minutes);

            return $existing->scheduled_at->lt($end) && $existingEnd->gt($start);
        });

        if ($conflicts) {
            throw ValidationException::withMessages([
                'scheduled_at' => 'This time overlaps with another accepted session.',
            ]);
        }
    }

    private function lockScheduleParticipants(int ...$userIds): void
    {
        $userIds = collect($userIds)->unique()->sort()->values()->all();
        User::query()->whereKey($userIds)->orderBy('id')->lockForUpdate()->get(['id']);
    }

    private function notifySessionParticipants(ExchangeSession $session): void
    {
        $session->loadMissing(['teacher', 'learner']);
        collect([$session->teacher, $session->learner])
            ->filter()
            ->unique('id')
            ->each(fn (User $participant) => $participant->notify(new SessionStatusChanged($session)));
    }

    public function sendMessage(Exchange $exchange, User $sender, string $body): Message
    {
        if ($exchange->hasStatus(Exchange::REJECTED, Exchange::CANCELLED)) {
            throw ValidationException::withMessages(['message' => 'This exchange is closed for new messages.']);
        }

        $message = $exchange->messages()->create(['sender_id' => $sender->id, 'message' => $body]);
        $message->setRelation('sender', $sender);
        $exchange->otherParticipant($sender)->notify(new NewMessage($message));

        return $message;
    }

    public function markMessagesRead(Exchange $exchange, User $reader): void
    {
        $exchange->messages()->where('sender_id', '!=', $reader->id)->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function review(Exchange $exchange, User $reviewer, array $data): Review
    {
        $this->ensureStatus($exchange, Exchange::COMPLETED);
        $reviewee = $exchange->otherParticipant($reviewer);

        $exists = $exchange->reviews()->where('reviewer_id', $reviewer->id)
            ->where('reviewee_id', $reviewee->id)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['rating' => 'You have already reviewed this exchange.']);
        }

        return $exchange->reviews()->create([
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);
    }

    private function ensureStatus(Exchange $exchange, string ...$allowed): void
    {
        if (! $exchange->hasStatus(...$allowed)) {
            throw ValidationException::withMessages([
                'status' => 'This action is not available while the exchange is '.$exchange->status.'.',
            ]);
        }
    }

    private function ensureSessionStatus(ExchangeSession $session, string ...$allowed): void
    {
        if (! in_array($session->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'This action is not available while the session is '.$session->status.'.',
            ]);
        }
    }
}
