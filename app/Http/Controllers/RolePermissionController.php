<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Permission;
use App\Models\RoleModules;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RolePermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $roleId = $request->get('role_id');

        $allModules = Module::where('parent_id', 0)
            ->with(['permissions', 'submenus.permissions', 'submenus.submenus.permissions'])
            ->orderBy('id', 'asc')
            ->paginate(50);

        $assignedModules = [];
        $assignedPermissions = [];

        if ($roleId) {
            $assignedModules = RoleModules::where('role_id', $roleId)->pluck('module_id')->toArray();
            $assignedPermissions = RolePermission::where('role_id', $roleId)->pluck('permission_id')->toArray();
        }

        return response()->json([
            'status' => 2000,
            'result' => [
                'all_modules' => $allModules,
                'modules'     => $assignedModules,
                'permissions' => $assignedPermissions,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'role_id'       => 'required|integer|exists:roles,id',
            'type'          => 'required|string|in:insert,remove',
            'module_id'     => 'nullable|integer|exists:modules,id',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $roleId = (int) $request->role_id;
        $type = $request->type;
        $moduleId = $request->module_id ? (int) $request->module_id : null;
        $permissionIds = array_map('intval', $request->permissions ?? []);

        if ($error = $this->cannotChange($request->user(), $roleId, $type, $moduleId, $permissionIds)) {
            return response()->json(['status' => 5000, 'type' => 'error', 'message' => $error], 403);
        }

        if ($moduleId) {
            if ($type === 'insert') {
                RoleModules::firstOrCreate([
                    'role_id'   => $roleId,
                    'module_id' => $moduleId,
                ]);
            } else {
                RoleModules::where('role_id', $roleId)->where('module_id', $moduleId)->delete();
            }
        }

        foreach ($permissionIds as $pId) {
            if ($type === 'insert') {
                RolePermission::firstOrCreate([
                    'role_id'       => $roleId,
                    'permission_id' => $pId,
                ]);
            } else {
                RolePermission::where('role_id', $roleId)->where('permission_id', $pId)->delete();
            }
        }

        return response()->json([
            'status'  => 2000,
            'message' => 'Role permissions updated successfully.',
        ]);
    }

    /**
     * Stops an admin from giving themselves (or anyone) more access than they have.
     * The Super Admin role always has everything and is never edited here.
     */
    private function cannotChange(User $user, int $roleId, string $type, ?int $moduleId, array $permissionIds): ?string
    {
        if ($roleId === Role::SUPER_ADMIN_ID) {
            return 'The Super Admin role always has every permission and cannot be changed.';
        }

        if ($user->isSuperAdmin()) {
            return null;
        }

        if (! $user->hasPermission($type === 'insert' ? 'role_permission_add' : 'role_permission_delete')) {
            return 'You do not have permission to do this.';
        }

        if ($roleId === (int) $user->role_id) {
            return 'You cannot change the permissions of your own role.';
        }

        if ($type === 'insert') {
            $own = Permission::whereIn('name', $user->permissionNames())->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (array_diff($permissionIds, $own)) {
                return 'You can only give permissions that you have yourself.';
            }

            $ownModules = RoleModules::where('role_id', $user->role_id)->pluck('module_id')->map(fn ($id) => (int) $id)->all();
            if ($moduleId && ! in_array($moduleId, $ownModules, true)) {
                return 'You can only give menu access that you have yourself.';
            }
        }

        return null;
    }
}
