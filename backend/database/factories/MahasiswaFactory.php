<?php

namespace Database\Factories;

use App\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mahasiswa>
 */
class MahasiswaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama' => $this->indonesianName(),
            'nama_pt' => fake()->randomElement([
                'Universitas Indonesia',
                'Institut Teknologi Bandung',
                'Universitas Gadjah Mada',
                'Institut Pertanian Bogor',
                'Universitas Airlangga',
                'Universitas Diponegoro',
                'Universitas Padjadjaran',
                'Universitas Brawijaya',
                'Universitas Sebelas Maret',
                'Universitas Sumatera Utara',
            ]),
            'nim' => fake()->unique()->numerify('##########'),
            'alamat' => fake()->streetAddress().', '.fake()->city(),
            'telp' => $this->phoneNumber(),
            'ipk' => $this->ipk(),
            'penghasilan_ortu' => fake()->numberBetween(1, 12) * 500_000,
        ];
    }

    private function ipk(): float
    {
        $roll = fake()->numberBetween(1, 100);

        return match (true) {
            $roll <= 8 => fake()->randomFloat(2, 3.51, 4.00),
            $roll <= 25 => fake()->randomFloat(2, 3.01, 3.50),
            $roll <= 70 => fake()->randomFloat(2, 2.50, 3.00),
            default => fake()->randomFloat(2, 1.00, 2.49),
        };
    }

    private function indonesianName(): string
    {
        $firstNames = [
            'Budi', 'Adit', 'Rizki', 'Dewi', 'Siti', 'Ahmad', 'Hendra', 'Rina',
            'Dian', 'Fajar', 'Taufik', 'Indah', 'Bayu', 'Rahma', 'Putri', 'Andi',
            'Eka', 'Wahyu', 'Joko', 'Nadia', 'Intan', 'Yoga', 'Maya', 'Galih',
        ];

        $lastNames = [
            'Santoso', 'Saputra', 'Wijaya', 'Pratama', 'Nugroho', 'Susanto',
            'Ramadhan', 'Permana', 'Wibowo', 'Setiawan', 'Putra', 'Sari',
            'Hidayat', 'Maulana', 'Syahputra', 'Utami', 'Lestari', 'Purnama',
            'Anggraini', 'Kusuma', 'Halim', 'Firmansyah', 'Rahmawati', 'Siregar',
        ];

        return fake()->randomElement($firstNames).' '.fake()->randomElement($lastNames);
    }

    private function phoneNumber(): string
    {
        $prefix = fake()->randomElement([
            '811', '812', '813', '815', '816', '817', '818', '819',
            '821', '822', '823', '831', '832', '833', '838',
            '852', '853', '855', '856', '857', '858', '889', '898',
        ]);

        return '+62 '.$prefix.'-'.fake()->numerify('####').'-'.fake()->numerify('####');
    }
}
