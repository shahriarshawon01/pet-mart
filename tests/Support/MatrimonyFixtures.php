<?php

namespace Tests\Support;

use App\Core\Sites\Site;
use App\Core\Sites\SiteContext;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Modules\Matrimony\Enums\ProfileStatus;
use App\Modules\Matrimony\Models\Profile;
use App\Modules\Matrimony\Models\Religion;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Builders for matrimony tests. */
trait MatrimonyFixtures
{
    protected function useMatrimony(): void
    {
        app(SiteContext::class)->set('matrimony');
    }

    protected function makeUser(array $attrs = []): User
    {
        do {
            $phone = '+88017'.random_int(10000000, 99999999);
        } while (User::where('phone', $phone)->exists());

        return User::create($attrs + [
            'name' => 'Member '.Str::random(4), 'phone' => $phone, 'password' => Hash::make('secret123'), 'type' => 2, 'status' => true,
        ]);
    }

    protected function makeStaff(array $permissions = [], bool $super = false): User
    {
        $roleId = Role::SUPER_ADMIN_ID;
        if (! $super) {
            $role = Role::create(['name' => 'r_'.Str::random(8), 'display_name' => 'Test', 'status' => 1]);
            foreach ($permissions as $name) {
                $perm = Permission::firstOrCreate(['name' => $name], ['display_name' => $name]);
                RolePermission::firstOrCreate(['role_id' => $role->id, 'permission_id' => $perm->id]);
            }
            $roleId = $role->id;
        }

        return $this->makeUser(['type' => 1, 'role_id' => $roleId, 'email' => Str::random(10).'@example.com']);
    }

    protected function makeProfile(array $attrs = [], ?User $user = null): Profile
    {
        $user ??= $this->makeUser();
        $user->joinSite(Site::byKey('matrimony'));

        $profile = Profile::create($attrs + [
            'user_id' => $user->id,
            'display_name' => $user->name,
            'gender' => 'female',
            'birth_date' => now()->subYears(25)->toDateString(),
            'religion_id' => Religion::value('id'),
            'marital_status' => 'never_married',
            'status' => ProfileStatus::Active->value,
        ]);

        return $profile->fresh();
    }
}
