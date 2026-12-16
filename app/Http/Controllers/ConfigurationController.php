<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Permission;
use App\Models\RoleModules;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConfigurationController extends Controller
{
    public function getConfigurations(Request $request): JsonResponse
    {
        $user = $request->user();
        // No role (or a switched-off role) means no menu and no permissions, never Super Admin.
        $isSuperAdmin = $user->isSuperAdmin();
        $permissionNames = $user->permissionNames();
        $allowedModuleIds = $permissionNames
            ? RoleModules::where('role_id', $user->role_id)->pluck('module_id')->map(fn ($id) => (int) $id)->all()
            : [];

        $modules = Module::where('parent_id', 0)
            ->where('status', true)
            ->with([
                'permissions',
                'submenus' => function ($q) {
                    $q->where('status', true)->with(['permissions', 'submenus' => function ($q2) {
                        $q2->where('status', true)->with('permissions');
                    }]);
                }
            ])
            ->orderBy('id', 'asc')
            ->get();

        if (! $isSuperAdmin) {
            $modules = $this->onlyAllowed($modules, $allowedModuleIds);
        }

        $userPermissions = $isSuperAdmin ? Permission::pluck('name')->all() : $permissionNames;

        return response()->json([
            'status' => 2000,
            'result' => [
                'menus'       => $modules,
                'permissions' => $userPermissions,
                'user'        => [
                    'id'     => $user->id,
                    'name'   => $user->name,
                    'email'  => $user->email,
                    'phone'  => $user->phone,
                    'avatar' => \App\Services\ImageStorage::url($user->image),
                ],
                'config'      => [
                    'name'         => 'Seba Dut',
                    'frontend_url' => config('app.frontend_url'),
                ],
                'badges'      => \App\Core\Admin\PendingCounts::all(),
            ]
        ]);
    }

    /** Keeps only the modules given to the role, at every menu level. */
    private function onlyAllowed(Collection $modules, array $allowedIds): Collection
    {
        return $modules
            ->filter(fn (Module $m) => in_array((int) $m->id, $allowedIds, true))
            ->each(function (Module $m) use ($allowedIds) {
                if ($m->relationLoaded('submenus')) {
                    $m->setRelation('submenus', $this->onlyAllowed($m->submenus, $allowedIds));
                }
            })
            ->values();
    }
}
