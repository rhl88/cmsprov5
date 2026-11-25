<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminRoleSeeder::class,
            AdminPermissionSeeder::class,
            AdminMenuTerminalSeeder::class,
            AdminMenuSeeder::class,
            AdminUserSeeder::class,
            UserGroupSeeder::class,
            ConfigGroupSeeder::class,
            ConfigItemSeeder::class,
            ContentSeeder::class,
            ContentTagSeeder::class,
        ]);
    }
}
