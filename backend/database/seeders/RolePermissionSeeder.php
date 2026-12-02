<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'mahasiswa-list',
            'mahasiswa-create',
            'mahasiswa-edit',
            'mahasiswa-delete',
            'beasiswa-list',
            'beasiswa-calculate',
            'report-export',
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'user-reset-password',
            'role-list',
            'role-create',
            'role-edit',
            'role-delete',
            // DSS — skema & konfigurasi
            'scheme-list',
            'scheme-create',
            'scheme-edit',
            'scheme-approve',
            'fuzzy-config',
            'rule-manage',
            // DSS — aplikasi & verifikasi
            'application-list',
            'verification-verify',
            // DSS — simulasi & assessment
            'simulation-run',
            'assessment-list',
            'assessment-run',
            'committee-review',
            'committee-decide',
            'audit-view',
            // Administrasi data analisis
            'analysis-reset',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::query()->where('guard_name', 'web')->get());

        $operator = Role::firstOrCreate(['name' => 'Operator', 'guard_name' => 'web']);
        $operator->syncPermissions([
            'mahasiswa-list',
            'mahasiswa-create',
            'mahasiswa-edit',
            'beasiswa-list',
            'beasiswa-calculate',
            'report-export',
            'scheme-list',
            'application-list',
            'verification-verify',
        ]);

        // Verifikator dokumen & berkas administrasi.
        $verifier = Role::firstOrCreate(['name' => 'Verifikator', 'guard_name' => 'web']);
        $verifier->syncPermissions([
            'scheme-list',
            'application-list',
            'verification-verify',
        ]);

        // Komite seleksi — review, keputusan, finalisasi.
        $committee = Role::firstOrCreate(['name' => 'Komite', 'guard_name' => 'web']);
        $committee->syncPermissions([
            'scheme-list',
            'application-list',
            'simulation-run',
            'assessment-list',
            'committee-review',
            'committee-decide',
        ]);

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@tsukamoto.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('Admin#12345'),
                'email_verified_at' => now(),
            ],
        );
        $adminUser->syncRoles(['Admin']);

        $operatorUser = User::firstOrCreate(
            ['email' => 'operator@tsukamoto.test'],
            [
                'name' => 'Operator Beasiswa',
                'password' => Hash::make('Operator#12345'),
                'email_verified_at' => now(),
            ],
        );
        $operatorUser->syncRoles(['Operator']);

        $verifierUser = User::firstOrCreate(
            ['email' => 'verifikator@tsukamoto.test'],
            [
                'name' => 'Verifikator Dokumen',
                'password' => Hash::make('Verifikator#12345'),
                'email_verified_at' => now(),
            ],
        );
        $verifierUser->syncRoles(['Verifikator']);

        $committeeUser = User::firstOrCreate(
            ['email' => 'komite@tsukamoto.test'],
            [
                'name' => 'Komite Seleksi',
                'password' => Hash::make('Komite#12345'),
                'email_verified_at' => now(),
            ],
        );
        $committeeUser->syncRoles(['Komite']);

        // Role Mahasiswa didefinisikan di sini; akunnya dibuat MahasiswaSeeder.
        // Hanya izin yang dibutuhkan portal mahasiswa: melihat daftar skema yang
        // dibuka. Data mahasiswa, skor global, dan administrasi tidak diberikan.
        $mahasiswaRole = Role::firstOrCreate(['name' => 'Mahasiswa', 'guard_name' => 'web']);
        $mahasiswaRole->syncPermissions([
            'scheme-list',
        ]);

        // Akun mahasiswa demo dibuat oleh MahasiswaSeeder agar langsung
        // terhubung ke data mahasiswa (users.mahasiswa_id).

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
