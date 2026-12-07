<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Coffee Taster Platform Permissions
     */
    protected array $permissions = [
        // User Management
        'users.view',
        'users.create',
        'users.update',
        'users.delete',

        // Roles & Permissions
        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',
        'permissions.view',
        'permissions.create',
        'permissions.delete',
        'permissions.assign',

        // Coffee Samples
        'coffee_samples.view',
        'coffee_samples.create',
        'coffee_samples.update',
        'coffee_samples.delete',

        // Coffee Gradings
        'coffee_gradings.view',
        'coffee_gradings.create',
        'coffee_gradings.delete',

        // Activity Logs
        'activity_logs.view',

        // Settings
        'settings.manage',
    ];

    public function run(): void
    {
        // Reset cached roles and permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Create all permissions
        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // ══════════════════════════════════════════════════════════
        // ROLE: Superadmin (all permissions)
        // ══════════════════════════════════════════════════════════

        $superadmin = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);
        $superadmin->givePermissionTo(Permission::all());

        // ══════════════════════════════════════════════════════════
        // ROLE: Admin (user & coffee management)
        // ══════════════════════════════════════════════════════════

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->givePermissionTo([
            'users.view',
            'users.create',
            'users.update',
            'coffee_samples.view',
            'coffee_samples.create',
            'coffee_samples.update',
            'coffee_samples.delete',
            'coffee_gradings.view',
            'coffee_gradings.create',
            'coffee_gradings.delete',
            'activity_logs.view',
        ]);

        // ══════════════════════════════════════════════════════════
        // ROLE: Taster (view samples, create gradings)
        // ══════════════════════════════════════════════════════════

        $taster = Role::firstOrCreate(['name' => 'taster', 'guard_name' => 'web']);
        $taster->givePermissionTo([
            'coffee_samples.view',
            'coffee_gradings.view',
            'coffee_gradings.create',
        ]);

        // ══════════════════════════════════════════════════════════
        // ROLE: Viewer (read-only access)
        // ══════════════════════════════════════════════════════════

        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->givePermissionTo([
            'coffee_samples.view',
            'coffee_gradings.view',
        ]);

        // ══════════════════════════════════════════════════════════
        // CREATE DEFAULT USERS
        // ══════════════════════════════════════════════════════════

        // Superadmin
        $superadminUser = User::firstOrCreate(
            ['email' => 'superadmin@ema-coffee.test'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make('superadmin123'),
                'phone'    => '+1234567890',
            ]
        );
        $superadminUser->assignRole('superadmin');

        // Admin
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@ema-coffee.test'],
            [
                'name'     => 'Admin User',
                'password' => Hash::make('admin123'),
            ]
        );
        $adminUser->assignRole('admin');

        // Taster
        $tasterUser = User::firstOrCreate(
            ['email' => 'taster@ema-coffee.test'],
            [
                'name'     => 'Coffee Taster',
                'password' => Hash::make('taster123'),
            ]
        );
        $tasterUser->assignRole('taster');

        // Viewer
        $viewerUser = User::firstOrCreate(
            ['email' => 'viewer@ema-coffee.test'],
            [
                'name'     => 'Guest Viewer',
                'password' => Hash::make('viewer123'),
            ]
        );
        $viewerUser->assignRole('viewer');
    }
}
