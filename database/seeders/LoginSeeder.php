<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class LoginSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'lihat-dashboard',
            'kelola-transaksi',
            'kelola-proyek',
            'lihat-laporan',
            'kelola-pengguna',
            'kelola-pengaturan',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // Role 1: Superadmin (akses penuh)
        $superadminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $superadminRole->syncPermissions($permissions);

        // Role 2: Admin (operasional kas & proyek)
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->syncPermissions([
            'lihat-dashboard',
            'kelola-transaksi',
            'kelola-proyek',
            'lihat-laporan',
        ]);

        // Akun contoh Superadmin
        $superadmin = User::updateOrCreate(
            ['email' => 'superadmin@winner.co.id'],
            [
                'name' => 'Superadmin',
                'password' => Hash::make('Winner'),
                'nip' => 'WNJ-2026-001',
                'departemen' => 'Teknologi Informasi & Sistem',
                'telepon' => '089876543210',
                'email_verified_at' => now(),
            ]
        );
        $superadmin->syncRoles(['superadmin']);

        // Akun contoh Admin
        $admin = User::updateOrCreate(
            ['email' => 'admin@winner.co.id'],
            [
                'name' => 'Finance',
                'password' => Hash::make('12345678'),
                'nip' => 'WNJ-2026-002',
                'departemen' => 'Keuangan & Akuntansi',
                'telepon' => '081234567890',
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['admin']);
    }
}
