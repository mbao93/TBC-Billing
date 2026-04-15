<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Auth\Permission;
use App\Models\Auth\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define permissions with their modules
        $permissions = [
            // User Management Permissions
            ['name' => 'Create User', 'slug' => 'users.create', 'module' => 'users', 'description' => 'Create new users'],
            ['name' => 'View Users', 'slug' => 'users.view', 'module' => 'users', 'description' => 'View list of users'],
            ['name' => 'Update User', 'slug' => 'users.update', 'module' => 'users', 'description' => 'Update user information'],
            ['name' => 'Delete User', 'slug' => 'users.delete', 'module' => 'users', 'description' => 'Delete users'],

            // Role Management Permissions
            ['name' => 'Create Role', 'slug' => 'roles.create', 'module' => 'roles', 'description' => 'Create new roles'],
            ['name' => 'View Roles', 'slug' => 'roles.view', 'module' => 'roles', 'description' => 'View list of roles'],
            ['name' => 'Update Role', 'slug' => 'roles.update', 'module' => 'roles', 'description' => 'Update role information'],
            ['name' => 'Delete Role', 'slug' => 'roles.delete', 'module' => 'roles', 'description' => 'Delete roles'],

            // Permission Management Permissions
            ['name' => 'Create Permission', 'slug' => 'permissions.create', 'module' => 'permissions', 'description' => 'Create new permissions'],
            ['name' => 'View Permissions', 'slug' => 'permissions.view', 'module' => 'permissions', 'description' => 'View list of permissions'],
            ['name' => 'Update Permission', 'slug' => 'permissions.update', 'module' => 'permissions', 'description' => 'Update permission information'],
            ['name' => 'Delete Permission', 'slug' => 'permissions.delete', 'module' => 'permissions', 'description' => 'Delete permissions'],
            ['name' => 'Assign Permissions', 'slug' => 'permissions.assign', 'module' => 'permissions', 'description' => 'Assign permissions to roles'],

            // Finance Module Permissions
            ['name' => 'View Finance Reports', 'slug' => 'finance.view', 'module' => 'finance', 'description' => 'View finance reports'],
            ['name' => 'Create Finance Entry', 'slug' => 'finance.create', 'module' => 'finance', 'description' => 'Create finance entries'],
            ['name' => 'Update Finance Entry', 'slug' => 'finance.update', 'module' => 'finance', 'description' => 'Update finance entries'],
            ['name' => 'Delete Finance Entry', 'slug' => 'finance.delete', 'module' => 'finance', 'description' => 'Delete finance entries'],
            ['name' => 'Approve Finance Entry', 'slug' => 'finance.approve', 'module' => 'finance', 'description' => 'Approve finance entries'],

            // Customer Support Module Permissions
            ['name' => 'View Support Tickets', 'slug' => 'support.view', 'module' => 'support', 'description' => 'View support tickets'],
            ['name' => 'Create Support Ticket', 'slug' => 'support.create', 'module' => 'support', 'description' => 'Create support tickets'],
            ['name' => 'Update Support Ticket', 'slug' => 'support.update', 'module' => 'support', 'description' => 'Update support tickets'],
            ['name' => 'Close Support Ticket', 'slug' => 'support.close', 'module' => 'support', 'description' => 'Close support tickets'],

            // Audit Module Permissions
            ['name' => 'View Audit Logs', 'slug' => 'audit.view', 'module' => 'audit', 'description' => 'View audit logs'],
            ['name' => 'Export Audit Logs', 'slug' => 'audit.export', 'module' => 'audit', 'description' => 'Export audit logs'],
        ];

        // Create permissions
        foreach ($permissions as $permissionData) {
            Permission::firstOrCreate(
                ['slug' => $permissionData['slug']],
                $permissionData
            );
        }

        // Assign permissions to roles
        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole) {
            // Admin gets all permissions
            $allPermissions = Permission::all()->pluck('id');
            $adminRole->permissions()->sync($allPermissions);
        }

        $financeOfficerRole = Role::where('name', 'Finance Officer')->first();
        if ($financeOfficerRole) {
            // Finance Officer gets finance and support view permissions
            $financePermissions = Permission::whereIn('slug', [
                'finance.view',
                'finance.create',
                'finance.update',
                'support.view',
                'users.view'
            ])->pluck('id');
            $financeOfficerRole->permissions()->sync($financePermissions);
        }

        $customerSupportRole = Role::where('name', 'Customer Support')->first();
        if ($customerSupportRole) {
            // Customer Support gets support permissions
            $supportPermissions = Permission::whereIn('slug', [
                'support.view',
                'support.create',
                'support.update',
                'support.close',
                'users.view'
            ])->pluck('id');
            $customerSupportRole->permissions()->sync($supportPermissions);
        }

        $auditorRole = Role::where('name', 'Auditor')->first();
        if ($auditorRole) {
            // Auditor gets audit and view permissions
            $auditPermissions = Permission::whereIn('slug', [
                'audit.view',
                'audit.export',
                'finance.view',
                'users.view',
                'roles.view'
            ])->pluck('id');
            $auditorRole->permissions()->sync($auditPermissions);
        }
    }
}
