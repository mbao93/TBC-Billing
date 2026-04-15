<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Auth\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $roles = ['Admin', 'Finance Officer', 'Customer Support', 'Auditor'];
        $descriptions = [
            'Admin' => 'Admin role with full access to the system',
            'Finance Officer' => 'Finance Officer role with access to the finance module',
            'Customer Support' => 'Customer Support role with access to the customer support module',
            'Auditor' => 'Auditor role with access to the audit module',
            'Customer' => 'Customer role with access to the Customer module',
        ];

        foreach ($roles as $role) {
            Role::create(['name' => $role, 'description' => $descriptions[$role]]);
        }
    }
}
