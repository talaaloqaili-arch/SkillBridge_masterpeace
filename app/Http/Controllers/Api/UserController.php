<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'is_active', 'created_at'])
            ->withCount(['listings', 'sentExchanges', 'receivedExchanges'])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(
                fn ($query) => $query->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
            ))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (User $user) => $this->userData($user, $request->user()));

        return response()->json([
            'data' => $users->items(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['required', 'boolean'],
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->role = $data['role'];
        $user->is_active = (bool) $data['is_active'];
        $user->save();
        $user->loadCount(['listings', 'sentExchanges', 'receivedExchanges']);

        return response()->json([
            'message' => 'User created.',
            'data' => $this->userData($user, $request->user()),
        ], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $user->loadCount(['listings', 'sentExchanges', 'receivedExchanges']);

        return response()->json([
            'data' => $this->userData($user, $request->user()),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'max:255'],
            'role' => ['sometimes', 'required', Rule::in(User::ROLES)],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);

        if ($data === []) {
            return response()->json([
                'message' => 'Provide at least one field to update.',
                'errors' => ['request' => ['Provide at least one field to update.']],
            ], 422);
        }

        $role = $data['role'] ?? $user->role;
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $user->is_active;
        if ($user->is($request->user()) && ($role !== User::ROLE_ADMIN || ! $isActive)) {
            return response()->json(['message' => 'You cannot demote or suspend your own account.'], 403);
        }

        $user->fill(array_intersect_key($data, array_flip(['name', 'email', 'password'])));
        $user->role = $role;
        $user->is_active = $isActive;
        $user->save();
        $user->loadCount(['listings', 'sentExchanges', 'receivedExchanges']);

        return response()->json([
            'message' => 'User updated.',
            'data' => $this->userData($user, $request->user()),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }
        if ($user->hasPaymentHistory()) {
            return response()->json([
                'message' => 'This user has payment history and cannot be deleted. Suspend the account to preserve financial records.',
            ], 409);
        }

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }
        $user->delete();

        return response()->json(null, 204);
    }

    private function userData(User $user, User $viewer): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'listings_count' => $user->listings_count,
            'exchanges_count' => $user->sent_exchanges_count + $user->received_exchanges_count,
            'created_at' => $user->created_at,
            'is_self' => $user->is($viewer),
        ];
    }
}
