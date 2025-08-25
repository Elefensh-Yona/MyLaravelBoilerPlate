<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Call other seeders first to ensure roles and base data exist
        $this->call([
            RolesAndPermissionsSeeder::class,
            StaffSeeder::class, // Staff must be seeded before Patients
            
        ]);

      
        // Create or find the Super Admin user
        $superAdminUser = User::updateOrCreate(
            ['email' => 'superadmin@geraye.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
            ]
        );
        $superAdminUser->assignRole(RoleEnum::SUPER_ADMIN->value);

        // Create or find the Admin user
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@geraye.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
            ]
        );
        $adminUser->assignRole(RoleEnum::ADMIN->value);
    }
}
