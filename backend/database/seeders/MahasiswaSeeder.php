<?php

namespace Database\Seeders;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MahasiswaSeeder extends Seeder
{
    /**
     * Data mahasiswa demo — deterministik, realistis, dan tersebar merata
     * antar fakultas/prodi dengan variasi IPK & penghasilan agar alur fuzzy
     * (rendah/sedang/tinggi) dan kuota per fakultas dapat diuji.
     *
     * Seeder bersifat idempotent: dijalankan ulang akan memperbarui data demo
     * yang sama (tanpa duplikasi NIM) dan tidak menyentuh data non-demo.
     */
    public function run(): void
    {
        $rows = [
            // [nama, nim, ipk, penghasilan(juta), fakultas, prodi, semester]
            ['Ahmad Fauzi',        '2210421001', 3.85, 2.5,  'Fakultas Teknik',      'Informatika', 5],
            ['Budi Santoso',       '2210421002', 3.20, 4.5,  'Fakultas Teknik',      'Informatika', 5],
            ['Citra Lestari',      '2210421003', 2.95, 1.8,  'Fakultas Teknik',      'Sipil', 7],
            ['Dwi Ramadhan',       '2210421004', 3.55, 8.0,  'Fakultas Teknik',      'Mesin', 3],
            ['Eka Putri',          '2210421005', 2.40, 2.0,  'Fakultas Teknik',      'Elektro', 5],
            ['Farhan Maulana',     '2210111001', 3.70, 3.0,  'Fakultas Ekonomi',     'Manajemen', 5],
            ['Gita Anggraini',     '2210111002', 3.10, 5.5,  'Fakultas Ekonomi',     'Akuntansi', 5],
            ['Hendra Wijaya',      '2210111003', 2.85, 1.5,  'Fakultas Ekonomi',     'Ekonomi Pembangunan', 7],
            ['Indah Sari',         '2210111004', 3.40, 9.5,  'Fakultas Ekonomi',     'Manajemen', 3],
            ['Joko Prasetyo',      '2210111005', 2.30, 3.2,  'Fakultas Ekonomi',     'Akuntansi', 5],
            ['Kartika Dewi',       '2210321001', 3.90, 1.2,  'Fakultas Ilmu Sosial', 'Sosiologi', 5],
            ['Lukman Hakim',       '2210321002', 3.05, 6.5,  'Fakultas Ilmu Sosial', 'Ilmu Komunikasi', 5],
            ['Maya Purnama',       '2210321003', 2.75, 2.2,  'Fakultas Ilmu Sosial', 'Psikologi', 7],
            ['Nadia Rahmawati',    '2210321004', 3.35, 4.0,  'Fakultas Ilmu Sosial', 'Psikologi', 3],
            ['Oscar Halim',        '2210321005', 2.20, 7.8,  'Fakultas Ilmu Sosial', 'Sosiologi', 5],
            ['Putri Utami',        '2210451001', 3.75, 2.8,  'Fakultas Kedokteran',  'Kedokteran', 5],
            ['Rizki Saputra',      '2210451002', 3.25, 3.8,  'Fakultas Kedokteran',  'Kedokteran Gigi', 5],
            ['Siti Aminah',        '2210451003', 2.90, 1.0,  'Fakultas Kedokteran',  'Farmasi', 7],
            ['Taufik Hidayat',     '2210451004', 3.50, 10.5, 'Fakultas Kedokteran',  'Kedokteran', 3],
            ['Wahyu Setiawan',     '2210451005', 2.45, 2.6,  'Fakultas Kedokteran',  'Farmasi', 5],
        ];

        $mahasiswaByNim = [];
        $index = 0;

        foreach ($rows as [$nama, $nim, $ipk, $penghasilan, $fakultas, $prodi, $semester]) {
            $index++;

            // Nilai alamat & telepon deterministik agar seeder dapat dijalankan
            // ulang tanpa menghasilkan data acak yang berbeda setiap kali.
            $m = Mahasiswa::updateOrCreate(
                ['nim' => $nim],
                [
                    'nama' => $nama,
                    'nama_pt' => 'Universitas Demo Tsukamoto',
                    'alamat' => 'Jl. Merdeka No. '.$index.', Bandung',
                    'telp' => '+62 812-'.str_pad((string) (1000 + $index), 4, '0', STR_PAD_LEFT).'-'.str_pad((string) (2000 + $index), 4, '0', STR_PAD_LEFT),
                    'ipk' => $ipk,
                    'penghasilan_ortu' => (int) round($penghasilan * 1_000_000),
                    'fakultas' => $fakultas,
                    'program_studi' => $prodi,
                    'semester' => $semester,
                ],
            );
            $mahasiswaByNim[$nim] = $m;
        }

        // Lima akun mahasiswa demo — masing-masing terhubung ke data
        // mahasiswa dengan profil berbeda agar skenario pengujian mudah:
        // - mahasiswa@  : profil "juara" (IPK 3.85, penghasilan rendah)
        // - budi@       : profil "menengah" (IPK 3.20, penghasilan sedang)
        // - eka@        : profil "dibawah syarat" (IPK 2.40 — tampil ineligible)
        // - kartika@    : skor tertinggi (IPK 3.90, penghasilan rendah)
        // - hendra@     : penerima dari Fakultas Ekonomi
        $accounts = [
            ['email' => 'mahasiswa@tsukamoto.test', 'name' => 'Ahmad Fauzi', 'password' => 'Mahasiswa#12345', 'nim' => '2210421001'],
            ['email' => 'budi@tsukamoto.test', 'name' => 'Budi Santoso', 'password' => 'Mahasiswa#12345', 'nim' => '2210421002'],
            ['email' => 'eka@tsukamoto.test', 'name' => 'Eka Putri', 'password' => 'Mahasiswa#12345', 'nim' => '2210421005'],
            ['email' => 'kartika@tsukamoto.test', 'name' => 'Kartika Dewi', 'password' => 'Mahasiswa#12345', 'nim' => '2210321001'],
            ['email' => 'hendra@tsukamoto.test', 'name' => 'Hendra Wijaya', 'password' => 'Mahasiswa#12345', 'nim' => '2210111003'],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'email_verified_at' => now(),
                    'mahasiswa_id' => $mahasiswaByNim[$account['nim']]->id,
                ],
            );
            $user->syncRoles(['Mahasiswa']);
        }
    }
}
