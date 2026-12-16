<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Creates the first Super Admin, plus a demo seller and buyer outside production.
 * Passwords come from SEED_ADMIN_PASSWORD / SEED_DEMO_PASSWORD. When one is empty, a random
 * password is generated and printed once. Existing accounts are never changed.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->createOnce(
            ['phone' => '+8801700000000'],
            [
                'name'        => 'Super Admin',
                'email'       => 'admin@petmart.com',
                'type'        => 1,
                'role_id'     => Role::where('name', 'super_admin')->value('id'),
                'status'      => true,
                'is_verified' => true,
            ],
            config('app.seed_admin_password'),
        );

        if (app()->isProduction()) {
            return;
        }

        $demoPassword = config('app.seed_demo_password');

        $this->createOnce(
            ['phone' => '+8801711111111'],
            [
                'name'        => 'Dhaka Pet Breeders',
                'email'       => 'seller@petmart.com',
                'type'        => 2,
                'status'      => true,
                'is_verified' => true,
                'bio'         => 'Certified pet breeder & seller in Dhanmondi, Dhaka.',
                'address'     => 'Road 27, Dhanmondi, Dhaka',
            ],
            $demoPassword,
        );

        $this->createOnce(
            ['phone' => '+8801722222222'],
            [
                'name'        => 'Rahim Ahmed',
                'email'       => 'buyer@petmart.com',
                'type'        => 3,
                'status'      => true,
                'is_verified' => false,
                'address'     => 'Uttara Sector 3, Dhaka',
            ],
            $demoPassword,
        );
    }

    private function createOnce(array $match, array $attributes, ?string $password): void
    {
        if (User::where($match)->exists()) {
            return;
        }

        $generated = blank($password);
        $password = $generated ? Str::password(16, symbols: false) : $password;

        User::create($match + $attributes + ['password' => Hash::make($password)]);

        if ($generated) {
            $this->command?->warn("Created {$attributes['email']} with a random password: {$password}");
            $this->command?->warn('Store it now. It is not saved anywhere else and will not be shown again.');
        } else {
            $this->command?->info("Created {$attributes['email']} with the password from .env.");
        }
    }
}
