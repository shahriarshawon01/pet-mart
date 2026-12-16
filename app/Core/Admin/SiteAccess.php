<?php

namespace App\Core\Admin;

use App\Models\RoleModules;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Which website an admin may work on, and which website a permission acts on.
 *
 * A role may use a website when it has that website's top menu group (the same rule as the
 * website switcher in the admin panel). A permission's website comes from its menu group:
 *   marketplace, dashboard → pet          matrimony → matrimony
 *   website_content, setting → the website selected with X-Site (banners, settings, contact messages)
 *   accesses, location → none (global: roles, admin users, modules, the shared location list)
 * Super admins may use every website.
 */
class SiteAccess
{
    /** Top menu group → website key; 'current' = the request's website; null = global. */
    private const GROUP_SITE = [
        'dashboard' => 'pet',
        'marketplace' => 'pet',
        'matrimony' => 'matrimony',
        'website_content' => 'current',
        'setting' => 'current',
        'accesses' => null,
    ];

    /** Modules whose data is shared by every website, although their menu sits in a site-specific group. */
    private const GLOBAL_MODULES = ['location'];

    /** The top menu group that opens each website. */
    private const SITE_MENU = ['pet' => 'marketplace', 'matrimony' => 'matrimony'];

    /** @var array<string, string|null>|null permission name → top menu group, loaded once per request */
    private static ?array $groups = null;

    /** Website keys this admin may work on. */
    public static function sitesFor(User $user): array
    {
        if ($user->isSuperAdmin()) {
            return array_keys(self::SITE_MENU);
        }
        if (! $user->role_id || $user->permissionNames() === []) {
            return [];
        }

        $menus = DB::table('modules')
            ->whereIn('id', RoleModules::where('role_id', $user->role_id)->select('module_id'))
            ->where('parent_id', 0)
            ->pluck('name')
            ->all();

        return array_keys(array_filter(self::SITE_MENU, fn ($menu) => in_array($menu, $menus, true)));
    }

    /** The website a permission acts on: a site key, or null when it is global. */
    public static function siteOf(string $permission, string $currentSite): ?string
    {
        $groups = self::groups();
        if (! array_key_exists($permission, $groups)) {
            return $currentSite; // unknown permission: never treat it as global
        }
        $group = $groups[$permission];
        if ($group === null) {
            return null;
        }
        $site = array_key_exists($group, self::GROUP_SITE) ? self::GROUP_SITE[$group] : 'current';

        return $site === 'current' ? $currentSite : $site;
    }

    /** True when the admin holds $permission and may use the website it acts on. */
    public static function allows(User $user, string $permission, string $currentSite): bool
    {
        if (! $user->hasPermission($permission)) {
            return false;
        }
        $site = self::siteOf($permission, $currentSite);

        return $site === null || in_array($site, self::sitesFor($user), true);
    }

    /** Clears the cached permission map (after menus or permissions change, and in tests). */
    public static function flush(): void
    {
        self::$groups = null;
    }

    /** permission name → its top menu group name (null for global modules). */
    private static function groups(): array
    {
        if (self::$groups !== null) {
            return self::$groups;
        }

        $modules = DB::table('modules')->get(['id', 'parent_id', 'name'])->keyBy('id');
        $top = function (int $id) use ($modules): ?string {
            $seen = [];
            while (isset($modules[$id]) && $modules[$id]->parent_id && ! isset($seen[$id])) {
                $seen[$id] = true;
                $id = (int) $modules[$id]->parent_id;
            }

            return $modules[$id]->name ?? null;
        };

        $groups = [];
        foreach (DB::table('permissions')->get(['name', 'module_id']) as $p) {
            $module = $modules[$p->module_id]->name ?? null;
            $groups[$p->name] = in_array($module, self::GLOBAL_MODULES, true) || ! $p->module_id ? null : $top((int) $p->module_id);
        }

        return self::$groups = $groups;
    }
}
