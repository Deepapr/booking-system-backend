<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Organization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // --------------------------------------------------
        // Roles
        // --------------------------------------------------
        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();
        $orgAdminRole   = Role::where('name', 'org_admin')->firstOrFail();
        $staffRole      = Role::where('name', 'staff')->firstOrFail();

        $defaultPassword = Hash::make('password');

        // --------------------------------------------------
        // Super Admin
        // --------------------------------------------------
        User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => $defaultPassword,
                'role_id' => $superAdminRole->id,
                'organization_id' => null,
            ]
        );

        // --------------------------------------------------
        // Organization
        // --------------------------------------------------
        $organization = Organization::updateOrCreate(
            ['name' => 'Demo Organization'],
            ['is_active' => true]
        );

        // --------------------------------------------------
        // Organization Admin
        // --------------------------------------------------
        User::updateOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'name' => 'Organization Admin',
                'password' => $defaultPassword,
                'role_id' => $orgAdminRole->id,
                'organization_id' => $organization->id,
            ]
        );

        // --------------------------------------------------
        // Staff User
        // --------------------------------------------------
        User::updateOrCreate(
            ['email' => 'staff@demo.com'],
            [
                'name' => 'Staff User',
                'password' => $defaultPassword,
                'role_id' => $staffRole->id,
                'organization_id' => $organization->id,
            ]
        );
    }
}