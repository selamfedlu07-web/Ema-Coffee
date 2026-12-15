<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Permission;

class RolePermissionController extends Controller
{
    // ── Format role for clean response ─────────────────────────
    private function formatRole(Role $role): array
    {
        return [
            'id'          => $role->id,
            'name'        => $role->name,
            'permissions' => $role->permissions->pluck('name'),
            'created_at'  => $role->created_at?->toIso8601String(),
        ];
    }

    // ── ROLES ──────────────────────────────────────────────────

    public function indexRoles(): JsonResponse
    {
        $roles = Role::with('permissions:id,name')->get();

        return response()->json($roles->map(fn ($r) => $this->formatRole($r)));
    }

    public function storeRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'unique:roles,name'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);

        if (! empty($data['permissions'])) {
            $role->givePermissionTo($data['permissions']);
        }

        ActivityLog::log('role_created', "Role '{$role->name}' created");

        return response()->json([
            'message' => 'Role created.',
            'role'    => $this->formatRole($role->load('permissions:id,name')),
        ], 201);
    }

    public function updateRole(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'name'          => ['sometimes', 'string', 'unique:roles,name,' . $role->id],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }

        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        ActivityLog::log('role_updated', "Role '{$role->name}' updated");

        return response()->json([
            'message' => 'Role updated.',
            'role'    => $this->formatRole($role->fresh()->load('permissions:id,name')),
        ]);
    }

    public function destroyRole(Role $role): JsonResponse
    {
        ActivityLog::log('role_deleted', "Role '{$role->name}' deleted");
        $role->delete();

        return response()->json(['message' => 'Role deleted.']);
    }

    // ── GET /api/roles/archived ────────────────────────────────
    public function archivedRoles(): JsonResponse
    {
        $roles = Role::onlyTrashed()->with('permissions:id,name')->latest('deleted_at')->get();

        return response()->json($roles->map(fn ($r) => $this->formatRole($r)));
    }

    // ── POST /api/roles/{id}/restore ───────────────────────────
    public function restoreRole(int $id): JsonResponse
    {
        $role = Role::onlyTrashed()->findOrFail($id);
        $role->restore();

        ActivityLog::log('role_restored', "Role '{$role->name}' restored");

        return response()->json([
            'message' => 'Role restored.',
            'role'    => $this->formatRole($role->fresh()->load('permissions:id,name')),
        ]);
    }

    // ── DELETE /api/roles/{id}/force ───────────────────────────
    public function forceDeleteRole(int $id): JsonResponse
    {
        $role = Role::onlyTrashed()->findOrFail($id);
        ActivityLog::log('role_force_deleted', "Role '{$role->name}' permanently deleted");
        $role->forceDelete();

        return response()->json(['message' => 'Role permanently deleted.']);
    }

    // ── PERMISSIONS ────────────────────────────────────────────

    public function indexPermissions(): JsonResponse
    {
        return response()->json(Permission::all(['id', 'name']));
    }

    public function storePermission(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'unique:permissions,name'],
        ]);

        $permission = Permission::create(['name' => $data['name'], 'guard_name' => 'web']);

        ActivityLog::log('permission_created', "Permission '{$permission->name}' created");

        return response()->json(['message' => 'Permission created.', 'permission' => $permission], 201);
    }

    public function destroyPermission(Permission $permission): JsonResponse
    {
        ActivityLog::log('permission_deleted', "Permission '{$permission->name}' archived");
        $permission->delete();

        return response()->json(['message' => 'Permission archived.']);
    }

    // ── GET /api/permissions/archived ─────────────────────────
    public function archivedPermissions(): JsonResponse
    {
        $permissions = Permission::onlyTrashed()->latest('deleted_at')->get(['id', 'name', 'deleted_at']);

        return response()->json($permissions);
    }

    // ── POST /api/permissions/{id}/restore ────────────────────
    public function restorePermission(int $id): JsonResponse
    {
        $permission = Permission::onlyTrashed()->findOrFail($id);
        $permission->restore();

        ActivityLog::log('permission_restored', "Permission '{$permission->name}' restored");

        return response()->json(['message' => 'Permission restored.', 'permission' => $permission]);
    }

    // ── DELETE /api/permissions/{id}/force ────────────────────
    public function forceDeletePermission(int $id): JsonResponse
    {
        $permission = Permission::onlyTrashed()->findOrFail($id);
        ActivityLog::log('permission_force_deleted', "Permission '{$permission->name}' permanently deleted");
        $permission->forceDelete();

        return response()->json(['message' => 'Permission permanently deleted.']);
    }

    // ── USER ROLE ASSIGNMENT ───────────────────────────────────

    public function assignRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'roles'   => ['required', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $user->syncRoles($data['roles']);

        ActivityLog::logModel('roles_assigned', $user, "Roles synced for user {$user->email}: " . implode(', ', $data['roles']));

        return response()->json([
            'message' => 'Roles assigned.',
            'user'    => $user->fresh()->only(['id', 'name', 'email']),
            'roles'   => $user->fresh()->getRoleNames(),
        ]);
    }

    public function assignPermission(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'permissions'   => ['required', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $user->syncPermissions($data['permissions']);

        ActivityLog::logModel('permissions_assigned', $user, "Direct permissions synced for user {$user->email}");

        return response()->json([
            'message'     => 'Permissions assigned.',
            'permissions' => $user->fresh()->getDirectPermissions()->pluck('name'),
        ]);
    }
}
