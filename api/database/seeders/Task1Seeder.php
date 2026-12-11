<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Task1Seeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = Role::updateOrCreate(
            ['slug' => 'super-admin'],
            [
                'name' => 'Super Admin',
                'permissions' => [
                    'dashboard.view',
                    'circulation.*',
                    'members.*',
                    'acquisitions.*',
                    'catalogs.*',
                    'services.*',
                    'reports.*',
                    'settings.*',
                    'admin.*',
                ],
            ]
        );

        $sirkulasiRole = Role::updateOrCreate(
            ['slug' => 'pustakawan-sirkulasi'],
            [
                'name' => 'Pustakawan Sirkulasi',
                'permissions' => ['dashboard.view', 'circulation.*', 'members.view', 'members.create', 'services.*'],
            ]
        );

        Role::updateOrCreate(
            ['slug' => 'pustakawan-katalog'],
            [
                'name' => 'Pustakawan Katalog',
                'permissions' => ['dashboard.view', 'acquisitions.*', 'catalogs.*', 'reports.view'],
            ]
        );

        $admin = User::where('email', 'admin@inlislite.local')->first();
        if ($admin) {
            $admin->update(['role_id' => $superAdmin->id, 'is_active' => true]);
        }

        User::updateOrCreate(
            ['email' => 'sirkulasi@inlislite.local'],
            [
                'name' => 'Petugas Loket Sirkulasi',
                'password' => Hash::make('password'),
                'role_id' => $sirkulasiRole->id,
                'is_active' => true,
            ]
        );

        if (AuditLog::count() === 0) {
            AuditLog::create([
                'user_id' => $admin?->id,
                'user_name' => $admin?->name ?? 'System',
                'action' => 'SYSTEM_INIT',
                'resource' => 'rbac',
                'resource_id' => (string) $superAdmin->id,
                'ip_address' => '127.0.0.1',
                'payload' => ['note' => 'Inisialisasi peran RBAC Back Office'],
                'created_at' => now(),
            ]);
        }
    }
}
