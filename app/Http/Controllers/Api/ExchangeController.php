<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exchange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExchangeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Exchange::STATUSES)],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $exchanges = Exchange::query()
            ->with(['listing:id,title', 'requester:id,name', 'recipient:id,name'])
            ->withCount(['sessions', 'messages'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(
                fn ($query) => $query->whereHas('listing', fn ($listing) => $listing->where('title', 'like', "%{$term}%"))
                    ->orWhereHas('requester', fn ($user) => $user->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('recipient', fn ($user) => $user->where('name', 'like', "%{$term}%"))
            ))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json([
            'data' => collect($exchanges->items())->map(fn (Exchange $exchange) => [
                'id' => $exchange->id,
                'status' => $exchange->status,
                'listing' => $exchange->listing ? ['title' => $exchange->listing->title] : null,
                'requester' => $exchange->requester ? ['name' => $exchange->requester->name] : null,
                'recipient' => $exchange->recipient ? ['name' => $exchange->recipient->name] : null,
                'sessions_count' => $exchange->sessions_count,
                'messages_count' => $exchange->messages_count,
                'created_at' => $exchange->created_at,
            ]),
            'meta' => [
                'current_page' => $exchanges->currentPage(),
                'last_page' => $exchanges->lastPage(),
                'total' => $exchanges->total(),
            ],
        ]);
    }

    public function show(Exchange $exchange): JsonResponse
    {
        $exchange->load([
            'listing:id,title,skill_id',
            'listing.skill:id,name',
            'requester:id,name,email',
            'recipient:id,name,email',
            'offeredSkill:id,name',
            'sessions:id,exchange_id,skill_id,scheduled_at,duration_minutes,status',
            'sessions.skill:id,name',
            'reviews:id,exchange_id,reviewer_id,rating,comment',
            'reviews.reviewer:id,name',
        ])->loadCount('messages');

        return response()->json(['data' => [
            'id' => $exchange->id,
            'status' => $exchange->status,
            'started_at' => $exchange->started_at,
            'completed_at' => $exchange->completed_at,
            'created_at' => $exchange->created_at,
            'listing' => $exchange->listing ? [
                'title' => $exchange->listing->title,
                'skill' => $exchange->listing->skill?->name,
            ] : null,
            'requester' => $exchange->requester ? [
                'name' => $exchange->requester->name,
                'email' => $exchange->requester->email,
            ] : null,
            'recipient' => $exchange->recipient ? [
                'name' => $exchange->recipient->name,
                'email' => $exchange->recipient->email,
            ] : null,
            'offered_skill' => $exchange->offeredSkill?->name,
            'sessions' => $exchange->sessions->map(fn ($session) => [
                'skill' => $session->skill?->name,
                'scheduled_at' => $session->scheduled_at,
                'duration_minutes' => $session->duration_minutes,
                'status' => $session->status,
            ]),
            'reviews' => $exchange->reviews->map(fn ($review) => [
                'reviewer' => $review->reviewer?->name,
                'rating' => $review->rating,
                'comment' => $review->comment,
            ]),
            'messages_count' => $exchange->messages_count,
        ]]);
    }
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'listing_id' => ['required', 'integer', 'exists:user_skill_listings,id'],
            'requester_id' => ['required', 'integer', 'exists:users,id'],
            'recipient_id' => ['required', 'integer', 'exists:users,id', 'different:requester_id'],
            'offered_skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'status' => ['sometimes', Rule::in(Exchange::STATUSES)],
        ]);

        $status = $data['status'] ?? Exchange::STATUSES[0];

        $exchange = new Exchange([
            'listing_id' => $data['listing_id'],
            'requester_id' => $data['requester_id'],
            'recipient_id' => $data['recipient_id'],
            'offered_skill_id' => $data['offered_skill_id'] ?? null,
        ]);
        $exchange->status = $status;

        if ($status === Exchange::ACTIVE) {
            $exchange->started_at = now();
        }
        if ($status === Exchange::COMPLETED) {
            $exchange->started_at ??= now();
            $exchange->completed_at = now();
        }

        $exchange->save();
        $exchange->load(['listing:id,title', 'requester:id,name', 'recipient:id,name'])
            ->loadCount(['sessions', 'messages']);

        return response()->json([
            'message' => 'Exchange created.',
            'data' => [
                'id' => $exchange->id,
                'status' => $exchange->status,
                'listing' => $exchange->listing ? ['title' => $exchange->listing->title] : null,
                'requester' => $exchange->requester ? ['name' => $exchange->requester->name] : null,
                'recipient' => $exchange->recipient ? ['name' => $exchange->recipient->name] : null,
                'sessions_count' => $exchange->sessions_count,
                'messages_count' => $exchange->messages_count,
                'started_at' => $exchange->started_at,
                'completed_at' => $exchange->completed_at,
                'created_at' => $exchange->created_at,
            ],
        ], 201);
    }

    public function update(Request $request, Exchange $exchange): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Exchange::STATUSES)],
        ]);

        if ($data['status'] === Exchange::ACTIVE) {
            $exchange->loadMissing('payment');
            if (! $exchange->paymentAllowsAcceptance()) {
                throw ValidationException::withMessages([
                    'status' => 'A payment must be confirmed and approved before this exchange can become active.',
                ]);
            }
        }

        $exchange->status = $data['status'];
        if ($data['status'] === Exchange::ACTIVE && ! $exchange->started_at) {
            $exchange->started_at = now();
        }
        if ($data['status'] === Exchange::COMPLETED && ! $exchange->completed_at) {
            $exchange->completed_at = now();
        }
        $exchange->save();
        $exchange->load(['listing:id,title', 'requester:id,name', 'recipient:id,name'])
            ->loadCount(['sessions', 'messages']);

        return response()->json([
            'message' => 'Exchange status changed to '.$exchange->status.'.',
            'data' => [
                'id' => $exchange->id,
                'status' => $exchange->status,
                'started_at' => $exchange->started_at,
                'completed_at' => $exchange->completed_at,
            ],
        ]);
    }
}
