<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleModules;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPermissionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function makeRole(array $permissions = [], bool $active = true, bool $petMenu = true): Role
    {
        $role = Role::create(['name' => 'role_'.Str::random(8), 'display_name' => 'Test role', 'status' => $active ? 1 : 0]);
        foreach ($permissions as $name) {
            $this->grant($role, $name);
        }
        // Pet Hub staff: the role has the Pet Hub menu group, as roles set up in the admin panel do.
        if ($petMenu) {
            RoleModules::firstOrCreate(['role_id' => $role->id, 'module_id' => Module::where('parent_id', 0)->where('name', 'marketplace')->value('id')]);
        }

        return $role;
    }

    private function permission(string $name): Permission
    {
        return Permission::firstOrCreate(['name' => $name], ['display_name' => $name]);
    }

    private function grant(Role $role, string $name): void
    {
        RolePermission::firstOrCreate(['role_id' => $role->id, 'permission_id' => $this->permission($name)->id]);
    }

    private function makeAdmin(?int $roleId, array $attrs = []): User
    {
        return User::create($attrs + [
            'name' => 'Admin '.Str::random(4),
            'phone' => '+88019'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
            'email' => Str::lower(Str::random(10)).'@example.com',
            'password' => Hash::make('secret123'),
            'type' => 1,
            'role_id' => $roleId,
            'status' => true,
        ]);
    }

    private function freePhone(): string
    {
        do {
            $local = '017'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (User::where('phone', '+88'.$local)->exists());

        return $local;
    }

    public function test_admin_without_permission_is_refused(): void
    {
        $this->actingAs($this->makeAdmin($this->makeRole()->id), 'web');

        $this->getJson('/api/v1/admin/members')->assertForbidden()->assertJsonPath('status', 5000);
        $this->getJson('/api/v1/admin/dashboard-stats')->assertForbidden();
        $this->getJson('/api/v1/admin/inquiries/sellers')->assertForbidden();
        $this->getJson('/api/roles')->assertForbidden();
        $this->getJson('/api/role_permissions')->assertForbidden();
        $this->getJson('/api/general_setting')->assertForbidden();
    }

    public function test_every_admin_can_use_own_profile_and_notifications(): void
    {
        $this->actingAs($this->makeAdmin($this->makeRole()->id), 'web');

        $this->getJson('/api/profile')->assertOk();
        $this->getJson('/api/v1/admin/notifications/summary')->assertOk();
    }

    public function test_permission_allows_only_that_action(): void
    {
        $this->actingAs($this->makeAdmin($this->makeRole(['user_view'])->id), 'web');
        $member = User::create([
            'name' => 'Member', 'phone' => '+88'.$this->freePhone(), 'password' => Hash::make('x12345'), 'type' => 2, 'status' => true,
        ]);

        $this->getJson('/api/v1/admin/members')->assertOk();
        $this->postJson("/api/v1/admin/members/{$member->id}/toggle-status")->assertForbidden();
        $this->deleteJson("/api/v1/admin/members/{$member->id}")->assertForbidden();
        $this->assertTrue((bool) $member->fresh()->status);
    }

    public function test_admin_with_no_role_or_inactive_role_gets_nothing(): void
    {
        foreach ([null, $this->makeRole(['user_view'], active: false)->id] as $roleId) {
            $this->actingAs($this->makeAdmin($roleId), 'web');

            $this->getJson('/api/v1/admin/members')->assertForbidden();
            $config = $this->postJson('/api/configurations')->assertOk()->json('result');
            $this->assertSame([], $config['menus']);
            $this->assertSame([], $config['permissions']);
        }
    }

    public function test_super_admin_passes_every_check(): void
    {
        $this->actingAs($this->makeAdmin(Role::SUPER_ADMIN_ID), 'web');

        $this->getJson('/api/v1/admin/members')->assertOk();
        $this->getJson('/api/v1/admin/dashboard-stats')->assertOk();
        $this->getJson('/api/roles')->assertOk();
        $this->getJson('/api/v1/admin/inquiries/sellers')->assertOk();
    }

    public function test_menu_shows_only_granted_submenus(): void
    {
        $parent = Module::create(['name' => 'p_'.Str::random(6), 'display_name' => 'Parent', 'link' => '#', 'icon' => 'x', 'parent_id' => 0, 'status' => 1]);
        $allowed = Module::create(['name' => 'a_'.Str::random(6), 'display_name' => 'Allowed', 'link' => '/a', 'icon' => 'x', 'parent_id' => $parent->id, 'status' => 1]);
        $hidden = Module::create(['name' => 'h_'.Str::random(6), 'display_name' => 'Hidden', 'link' => '/h', 'icon' => 'x', 'parent_id' => $parent->id, 'status' => 1]);

        $role = $this->makeRole(['user_view'], petMenu: false);
        foreach ([$parent, $allowed] as $m) {
            RoleModules::create(['role_id' => $role->id, 'module_id' => $m->id]);
        }
        $this->actingAs($this->makeAdmin($role->id), 'web');

        $menus = collect($this->postJson('/api/configurations')->assertOk()->json('result.menus'));
        $this->assertSame([$parent->id], $menus->pluck('id')->all());
        $submenuIds = collect($menus->first()['submenus'])->pluck('id');
        $this->assertSame([$allowed->id], $submenuIds->all());
        $this->assertNotContains($hidden->id, $submenuIds);
    }

    public function test_role_permissions_cannot_be_escalated(): void
    {
        $myRole = $this->makeRole(['role_permission_add', 'user_view']);
        $otherRole = $this->makeRole();
        $this->actingAs($this->makeAdmin($myRole->id), 'web');

        $notMine = $this->permission('user_delete')->id;
        $mine = $this->permission('user_view')->id;

        $this->postJson('/api/role_permissions', ['role_id' => $myRole->id, 'type' => 'insert', 'permissions' => [$notMine]])->assertForbidden();
        $this->postJson('/api/role_permissions', ['role_id' => $otherRole->id, 'type' => 'insert', 'permissions' => [$notMine]])->assertForbidden();
        $this->postJson('/api/role_permissions', ['role_id' => Role::SUPER_ADMIN_ID, 'type' => 'remove', 'permissions' => [$mine]])->assertForbidden();
        $this->postJson('/api/role_permissions', ['role_id' => $otherRole->id, 'type' => 'remove', 'permissions' => [$mine]])->assertForbidden();

        $this->postJson('/api/role_permissions', ['role_id' => $otherRole->id, 'type' => 'insert', 'permissions' => [$mine]])
            ->assertOk()->assertJsonPath('status', 2000);
        $this->assertDatabaseHas('role_permissions', ['role_id' => $otherRole->id, 'permission_id' => $mine]);
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $otherRole->id, 'permission_id' => $notMine]);
    }

    public function test_only_super_admin_manages_super_admins_and_nobody_changes_own_role(): void
    {
        $myRole = $this->makeRole(['admin_user_add', 'admin_user_update', 'admin_user_delete']);
        $otherRole = $this->makeRole();
        $me = $this->makeAdmin($myRole->id);
        $super = $this->makeAdmin(Role::SUPER_ADMIN_ID);
        $this->actingAs($me, 'web');

        $payload = fn (array $extra = []) => $extra + [
            'name' => 'New Admin', 'email' => Str::lower(Str::random(10)).'@example.com', 'phone' => $this->freePhone(),
            'password' => 'secret1234', 'password_confirmation' => 'secret1234', 'status' => true,
        ];
        $noPassword = ['password' => null, 'password_confirmation' => null];

        $this->postJson('/api/v1/admin/users', $payload(['role_id' => Role::SUPER_ADMIN_ID]))->assertForbidden();
        $this->putJson("/api/v1/admin/users/{$super->id}", $payload(['role_id' => Role::SUPER_ADMIN_ID, 'email' => $super->email] + $noPassword))->assertForbidden();
        $this->postJson("/api/v1/admin/users/{$super->id}/toggle-status")->assertForbidden();
        $this->deleteJson("/api/v1/admin/users/{$super->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/users/{$me->id}", $payload(['role_id' => $otherRole->id, 'email' => $me->email] + $noPassword))->assertForbidden();

        $this->assertSame(Role::SUPER_ADMIN_ID, (int) $super->fresh()->role_id);
        $this->assertTrue((bool) $super->fresh()->status);
        $this->assertSame($myRole->id, (int) $me->fresh()->role_id);

        $this->postJson('/api/v1/admin/users', $payload(['role_id' => $otherRole->id]))->assertCreated();
    }

    public function test_super_admin_role_cannot_be_changed_by_others(): void
    {
        $this->actingAs($this->makeAdmin($this->makeRole(['role_update'])->id), 'web');

        $this->putJson('/api/roles/'.Role::SUPER_ADMIN_ID, ['status' => 0])->assertForbidden();
        $this->assertSame(1, (int) Role::find(Role::SUPER_ADMIN_ID)->status);
    }

    public function test_general_lookup_no_longer_lists_users(): void
    {
        $this->actingAs($this->makeAdmin($this->makeRole()->id), 'web');

        $this->postJson('/api/general', ['user', 'role'])->assertOk()
            ->assertJsonMissingPath('result.user')
            ->assertJsonStructure(['result' => ['role']]);
    }
}
