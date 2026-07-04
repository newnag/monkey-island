<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@monkeyisland.com',
        ]);

        $this->call([
            RoleSeeder::class,
            SubjectSeeder::class,
            QuestionSeeder::class,
            CardSeeder::class,
        ]);

        // assign role เฉพาะ local เพื่อความสะดวกตอน dev — บน production ต้อง assign เองผ่าน tinker (ดู docs/DEPLOYMENT.md §6)
        if (app()->environment('local')) {
            $admin->assignRole('admin');
        }
    }
}
