<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Idempotent by design (firstOrCreate) so it is safe to run repeatedly,
     * including on production via `php artisan db:seed --class=RoleSeeder`.
     * This seeder intentionally does NOT assign the role to any user — see
     * docs/DEPLOYMENT.md for the tinker/artisan command to grant the `admin`
     * role to a specific account.
     */
    public function run(): void
    {
        Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);
    }
}
