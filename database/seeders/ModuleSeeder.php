<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\RoleModules;
use App\Models\RolePermission;
use Illuminate\Database\Seeder;
use App\Models\Module;

class ModuleSeeder extends Seeder
{
    public function run()
    {
        // Idempotent: safe to run again after adding modules. Existing rows are updated by name and
        // existing role grants are kept (it used to truncate, which wiped every role's permissions).

        $modules = [
            [
                'display_name' => 'Dashboard',
                'name'         => 'dashboard',
                'link'         => '/admin/dashboard',
                'icon'         => 'fa-gauge-high',
                'permissions'  => ['view'],
            ],
            [
                'display_name' => 'Pet Hub',
                'name'         => 'marketplace', // internal key: permission names stay marketplace_*
                'link'         => '#',
                'icon'         => 'fa-store',
                'permissions'  => ['show'],
                'submenus'     => [
                    ['display_name' => 'Listing moderation', 'name' => 'moderation', 'link' => '/admin/pet-mart/moderation', 'icon' => 'fa-clipboard-check', 'permissions' => ['view', 'approve', 'reject', 'feature']],
                    ['display_name' => 'All listings', 'name' => 'listing', 'link' => '/admin/pet-mart/listings', 'icon' => 'fa-list', 'permissions' => ['view', 'delete']],
                    ['display_name' => 'Reports', 'name' => 'report', 'link' => '/admin/pet-mart/reports', 'icon' => 'fa-flag', 'permissions' => ['view', 'resolve', 'dismiss']],
                    ['display_name' => 'Inquiries', 'name' => 'inquiry', 'link' => '/admin/pet-mart/inquiries', 'icon' => 'fa-comments', 'permissions' => ['view', 'update', 'delete']],
                    ['display_name' => 'Members', 'name' => 'user', 'link' => '/admin/pet-mart/members', 'icon' => 'fa-users', 'permissions' => ['view', 'verify', 'update', 'delete']],
                    ['display_name' => 'Categories', 'name' => 'category', 'link' => '/admin/pet-mart/categories', 'icon' => 'fa-layer-group', 'permissions' => ['view', 'add', 'update', 'delete']],
                ],
            ],
            [
                // Shared by every website: shows the data of the website selected in the admin top bar.
                'display_name' => 'Website content',
                'name'         => 'website_content',
                'link'         => '#',
                'icon'         => 'fa-globe',
                'permissions'  => ['show'],
                'submenus'     => [
                    ['display_name' => 'Banners', 'name' => 'banner', 'link' => '/admin/content/banners', 'icon' => 'fa-image', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'Contact messages', 'name' => 'contact_message', 'link' => '/admin/content/messages', 'icon' => 'fa-envelope-open-text', 'permissions' => ['view', 'update', 'delete']],
                ],
            ],
            [
                'display_name' => 'Access control',
                'name'         => 'accesses',
                'link'         => '#',
                'icon'         => 'fa-shield-halved',
                'permissions'  => ['show'],
                'submenus'     => [
                    ['display_name' => 'Users', 'name' => 'admin_user', 'link' => '/admin/users', 'icon' => 'fa-user-gear', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'Roles', 'name' => 'role', 'link' => '/admin/role', 'icon' => 'fa-user-shield', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'Role permissions', 'name' => 'role_permission', 'link' => '/admin/role_permissions', 'icon' => 'fa-key', 'permissions' => ['add', 'delete']],
                    ['display_name' => 'Modules', 'name' => 'module', 'link' => '/admin/module', 'icon' => 'fa-cubes', 'permissions' => ['view', 'add', 'update', 'delete']],
                ],
            ],
            [
                'display_name' => 'Settings',
                'name'         => 'setting',
                'link'         => '#',
                'icon'         => 'fa-gear',
                'permissions'  => ['show'],
                'submenus'     => [
                    ['display_name' => 'Locations', 'name' => 'location', 'link' => '/admin/locations', 'icon' => 'fa-map-location-dot', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'General settings', 'name' => 'general_setting', 'link' => '/admin/general_setting', 'icon' => 'fa-sliders', 'permissions' => ['view', 'update']],
                ],
            ],
            // Matrimony site. Admin API: /api/v1/admin/matrimony/* (app/Modules/Matrimony/routes/admin.php)
            [
                'display_name' => 'Matrimony',
                'name'         => 'matrimony',
                'link'         => '#',
                'icon'         => 'fa-ring',
                'permissions'  => ['show'],
                'submenus'     => [
                    ['display_name' => 'Dashboard', 'name' => 'matrimony_dashboard', 'link' => '/admin/matrimony/dashboard', 'icon' => 'fa-chart-line', 'permissions' => ['view']],
                    ['display_name' => 'Profiles', 'name' => 'matrimony_profile', 'link' => '/admin/matrimony/profiles', 'icon' => 'fa-id-card', 'permissions' => ['view', 'add', 'update', 'approve', 'reject', 'suspend', 'delete']],
                    ['display_name' => 'Photo verification', 'name' => 'matrimony_photo', 'link' => '/admin/matrimony/photos', 'icon' => 'fa-images', 'permissions' => ['view', 'approve', 'reject']],
                    ['display_name' => 'NID verification', 'name' => 'matrimony_verification', 'link' => '/admin/matrimony/verifications', 'icon' => 'fa-user-check', 'permissions' => ['view', 'approve', 'reject']],
                    ['display_name' => 'Payments', 'name' => 'matrimony_payment', 'link' => '/admin/matrimony/payments', 'icon' => 'fa-money-check-dollar', 'permissions' => ['view', 'approve', 'reject']],
                    ['display_name' => 'Subscriptions', 'name' => 'matrimony_subscription', 'link' => '/admin/matrimony/subscriptions', 'icon' => 'fa-crown', 'permissions' => ['view', 'grant', 'extend', 'cancel']],
                    ['display_name' => 'Contact requests', 'name' => 'matrimony_contact_request', 'link' => '/admin/matrimony/contact-requests', 'icon' => 'fa-address-book', 'permissions' => ['view', 'approve', 'decline']],
                    ['display_name' => 'Reports', 'name' => 'matrimony_report', 'link' => '/admin/matrimony/reports', 'icon' => 'fa-flag', 'permissions' => ['view', 'resolve']],
                    ['display_name' => 'Success stories', 'name' => 'matrimony_story', 'link' => '/admin/matrimony/stories', 'icon' => 'fa-heart', 'permissions' => ['view', 'approve', 'reject']],
                    ['display_name' => 'Plans & payment methods', 'name' => 'matrimony_plan', 'link' => '/admin/matrimony/plans', 'icon' => 'fa-tags', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'Lists & questions', 'name' => 'matrimony_catalog', 'link' => '/admin/matrimony/catalog', 'icon' => 'fa-list-check', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'Consultants & appointments', 'name' => 'matrimony_consultant', 'link' => '/admin/matrimony/consultants', 'icon' => 'fa-user-tie', 'permissions' => ['view', 'add', 'update', 'delete']],
                    ['display_name' => 'Leads', 'name' => 'matrimony_lead', 'link' => '/admin/matrimony/leads', 'icon' => 'fa-bullseye', 'permissions' => ['view', 'add', 'update']],
                    ['display_name' => 'SMS templates', 'name' => 'matrimony_sms', 'link' => '/admin/matrimony/sms-templates', 'icon' => 'fa-comment-sms', 'permissions' => ['view', 'update']],
                    ['display_name' => 'Account deletion', 'name' => 'matrimony_account', 'link' => '/admin/matrimony/deletion-requests', 'icon' => 'fa-user-xmark', 'permissions' => ['view', 'process']],
                    ['display_name' => 'Audit log', 'name' => 'matrimony_audit', 'link' => '/admin/matrimony/audit', 'icon' => 'fa-clipboard-list', 'permissions' => ['view']],
                ],
            ],
        ];

        foreach ($modules as $menu) {
            $permissions = isset($menu['permissions']) ? $menu['permissions'] : [];
            $submenus = isset($menu['submenus']) ? $menu['submenus'] : [];
            unset($menu['permissions']);
            unset($menu['submenus']);

            $parent = $this->insertModule($menu);
            $this->insertRoleModule($parent->id, 1);

            foreach ($permissions as $permission) {
                $new_permission = $this->insertPermission($parent->name, $permission, $parent->display_name, $parent->id);
                $this->insertRolePermission($new_permission->id, 1);
            }

            foreach ($submenus as $submenu) {
                $permissions = isset($submenu['permissions']) ? $submenu['permissions'] : [];
                $subSubMenus = isset($submenu['submenus']) ? $submenu['submenus'] : [];
                unset($submenu['permissions']);
                unset($submenu['submenus']);

                $subParent = $this->insertModule($submenu, $parent->id);
                $this->insertRoleModule($subParent->id, 1);

                foreach ($permissions as $permission) {
                    $new_permission = $this->insertPermission($subParent->name, $permission, $subParent->display_name, $subParent->id);
                    $this->insertRolePermission($new_permission->id, 1);
                }

                foreach ($subSubMenus as $subSubMenu) {
                    $permissions = isset($subSubMenu['permissions']) ? $subSubMenu['permissions'] : [];
                    unset($subSubMenu['permissions']);
                    unset($subSubMenu['submenus']);

                    $module = $this->insertModule($subSubMenu, $subParent->id);
                    $this->insertRoleModule($module->id, 1);

                    foreach ($permissions as $permission) {
                        $new_permission = $this->insertPermission($module->name, $permission, $module->display_name, $module->id);
                        $this->insertRolePermission($new_permission->id, 1);
                    }
                }
            }
        }

        $this->carryOverWebsiteContent();
    }

    /** Roles that could open Banners or Contact messages keep them after the move into "Website content". */
    private function carryOverWebsiteContent(): void
    {
        $group = Module::where('name', 'website_content')->first();
        if (! $group) {
            return;
        }
        $childIds = Module::whereIn('name', ['banner', 'contact_message'])->pluck('id');
        $show = Permission::where('name', 'website_content_show')->first();
        foreach (RoleModules::whereIn('module_id', $childIds)->pluck('role_id')->unique() as $roleId) {
            $this->insertRoleModule($group->id, $roleId);
            $show && $this->insertRolePermission($show->id, $roleId);
        }
    }

    public function insertModule($data, $parent_id = 0)
    {
        return Module::updateOrCreate(['name' => $data['name']], $data + ['parent_id' => $parent_id]);
    }

    public function insertRoleModule($module_id, $role_id = 1)
    {
        return RoleModules::firstOrCreate(['role_id' => $role_id, 'module_id' => $module_id]);
    }

    public function insertPermission($name, $permission, $display_name, $module_id)
    {
        return Permission::updateOrCreate(
            ['name' => $name . '_' . $permission],
            ['module_id' => $module_id, 'display_name' => $display_name . ' ' . str_replace('_', ' ', $permission)]
        );
    }

    public function insertRolePermission($permission_id, $role_id = 1)
    {
        return RolePermission::firstOrCreate(['role_id' => $role_id, 'permission_id' => $permission_id]);
    }
}
