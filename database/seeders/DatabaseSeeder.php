<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminUserSeeder::class,
            ModuleSeeder::class,
            GeneralSettingSeeder::class,
            LocationSeeder::class,
            CountrySeeder::class,
            \App\Modules\Matrimony\Database\seeders\MatrimonySeeder::class,
            \App\Modules\Matrimony\Database\seeders\MatrimonyDemoSeeder::class, // dev only: skips itself in production
            CategorySeeder::class,
            ProductSeeder::class,
        ]);
    }
}
