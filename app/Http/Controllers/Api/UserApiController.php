<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserApiController extends Controller
{
    // ── Format a user for API responses ───────────────────────
    private function formatUser(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'phone'      => $user->phone,
            'avatar'     => $user->avatar,
            'bio'        => $user->bio,
            'roles'      => $user->getRoleNames(),
            'permissions'=> $user->getAllPermissions()->pluck('name'),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    // ── GET /api/users ─────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $users = User::with('roles')
            ->when($request->filled('role'), fn ($q) => $q->role($request->role))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        // Clean up each user in the paginated result
        $users->getCollection()->transform(fn ($u) => $this->formatUser($u));

        return response()->json($users);
    }

    // ── POST /api/users ────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'phone'    => ['nullable', 'string', 'max:20'],
            'roles'    => ['nullable', 'array'],
            'roles.*'  => ['string', 'exists:roles,name'],
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'phone'    => $data['phone'] ?? null,
        ]);

        if (! empty($data['roles'])) {
            $user->assignRole($data['roles']);
        }

        ActivityLog::logModel('user_created', $user, "User {$user->email} created by admin");

        return response()->json([
            'message' => 'User created.',
            'user'    => $this->formatUser($user->fresh()->load('roles')),
        ], 201);
    }

    // ── GET /api/users/{id} ────────────────────────────────────
    public function show(User $user): JsonResponse
    {
        return response()->json($this->formatUser($user->load('roles')));
    }

    // ── PUT /api/users/{id} ────────────────────────────────────
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['sometimes', 'string', 'max:255'],
            'email'    => ['sometimes', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => ['sometimes', 'string', 'min:8'],
            'phone'    => ['nullable', 'string', 'max:20'],
            'roles'    => ['nullable', 'array'],
            'roles.*'  => ['string', 'exists:roles,name'],
        ]);

        $user->update(array_filter([
            'name'     => $data['name']     ?? null,
            'email'    => $data['email']    ?? null,
            'password' => isset($data['password']) ? Hash::make($data['password']) : null,
            'phone'    => $data['phone']    ?? null,
        ], fn ($v) => $v !== null));

        if (array_key_exists('roles', $data)) {
            $user->syncRoles($data['roles'] ?? []);
        }

        ActivityLog::logModel('user_updated', $user, "User {$user->email} updated by admin");

        return response()->json([
            'message' => 'User updated.',
            'user'    => $this->formatUser($user->fresh()->load('roles')),
        ]);
    }

    // ── DELETE /api/users/{id} ─────────────────────────────────
    public function destroy(User $user): JsonResponse
    {
        ActivityLog::logModel('user_deleted', $user, "User {$user->email} deleted by admin");
        $user->delete();

        return response()->json(['message' => 'User archived.']);
    }

    // ── GET /api/users/archived ────────────────────────────────
    public function archived(): JsonResponse
    {
        $users = User::onlyTrashed()
            ->with('roles')
            ->latest('deleted_at')
            ->paginate(15);

        $users->getCollection()->transform(fn ($u) => $this->formatUser($u));

        return response()->json($users);
    }

    // ── POST /api/users/{id}/restore ───────────────────────────
    public function restore(int $id): JsonResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        ActivityLog::logModel('user_restored', $user, "User {$user->email} restored by admin");

        return response()->json([
            'message' => 'User restored.',
            'user'    => $this->formatUser($user->fresh()->load('roles')),
        ]);
    }

    // ── DELETE /api/users/{id}/force ───────────────────────────
    public function forceDelete(int $id): JsonResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        ActivityLog::logModel('user_force_deleted', $user, "User {$user->email} permanently deleted by admin");
        $user->forceDelete();

        return response()->json(['message' => 'User permanently deleted.']);
    }
}
