<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',
            
            // Staff management
            'view staff',
            'create staff',
            'edit staff',
            'delete staff',
            'export staff',
            
            // Role management
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',
            'assign roles',
            
            // Permission management
            'view permissions',
            'create permissions',
            'edit permissions',
            'delete permissions',
            
            // Message management
            'view messages',
            'create messages',
            'edit messages',
            'delete messages',
            
            // System administration
            'access admin panel',
            'view system logs',
            'manage settings',
            'backup database',
            'restore database',
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission]);
        }

        // Create roles and assign permissions
        
        // Super Admin - all permissions
        $superAdminRole = Role::updateOrCreate(['name' => RoleEnum::SUPER_ADMIN->value]);
        $superAdminRole->givePermissionTo(Permission::all());

        // Admin - most permissions except system critical ones
        $adminRole = Role::updateOrCreate(['name' => RoleEnum::ADMIN->value]);
        $adminPermissions = [
            'view users', 'create users', 'edit users', 'delete users',
            'view staff', 'create staff', 'edit staff', 'delete staff', 'export staff',
            'view roles', 'create roles', 'edit roles', 'delete roles', 'assign roles',
            'view permissions',
            'view messages', 'create messages', 'edit messages', 'delete messages',
            'access admin panel', 'view system logs', 'manage settings',
        ];
        $adminRole->givePermissionTo($adminPermissions);

        // Manager - limited administrative permissions
        $managerRole = Role::updateOrCreate(['name' => RoleEnum::MANAGER->value]);
        $managerPermissions = [
            'view users', 'edit users',
            'view staff', 'create staff', 'edit staff', 'export staff',
            'view messages', 'create messages', 'edit messages',
            'access admin panel',
        ];
        $managerRole->givePermissionTo($managerPermissions);

        // Staff - basic permissions
        $staffRole = Role::updateOrCreate(['name' => RoleEnum::STAFF->value]);
        $staffPermissions = [
            'view messages', 'create messages',
        ];
        $staffRole->givePermissionTo($staffPermissions);

        // User - minimal permissions
        $userRole = Role::updateOrCreate(['name' => RoleEnum::USER->value]);
        $userPermissions = [
            'view messages',
        ];
        $userRole->givePermissionTo($userPermissions);
    }
}