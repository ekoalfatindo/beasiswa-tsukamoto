# e-Beasiswa Tsukamoto

Sistem pendukung keputusan beasiswa berbasis **Fuzzy Tsukamoto** dengan Laravel 13
dan SPA Svelte 5.

Mahasiswa dinilai dari **IPK** dan **penghasilan orang tua** memakai 12 aturan
fuzzy; skor 0–100 digunakan untuk memeringkat kandidat penerima beasiswa.

## Stack

| Lapisan  | Teknologi                                        |
| -------- | ------------------------------------------------ |
| Backend  | Laravel 13, PHP 8.4, MySQL 8                     |
| API      | REST `/api/v1`, Sanctum token, Spatie Permission |
| Frontend | Svelte 5 (runes), Vite 8, Tailwind CSS 4         |
| UI       | SweetAlert2, toast, Lucide, Plus Jakarta Sans    |
| Export   | OpenSpout (XLSX streaming)                       |

## Struktur

```text
tsukamoto/
├── backend/     # Laravel REST API
├── frontend/    # Svelte 5 SPA
└── docs/        # analisis, desain, arsitektur, API, panduan, laporan
```

## Fitur

- Login/logout token (tanpa registrasi publik) dengan RBAC lima role: Admin,
  Operator, Verifikator, Komite, dan Mahasiswa.
- Reset kata sandi oleh Admin ke kata sandi default `Password123` (satu akun atau
  massal) dengan kewajiban ganti kata sandi yang **ditegakkan di backend**.
- Dashboard adaptif: staf melihat statistik global, mahasiswa hanya melihat
  ringkasan dan hasil seleksi miliknya sendiri.
- CRUD mahasiswa dengan pencarian, filter, sort, pagination, dan ekspor XLSX.
- Perhitungan Fuzzy Tsukamoto otomatis saat simpan/ubah + hitung ulang massal,
  termasuk rincian derajat keanggotaan dan kontribusi setiap aturan.
- Modul DSS seleksi beasiswa: skema, kriteria, variabel & membership function,
  rule base, versi konfigurasi (approve/lock), pendaftaran mahasiswa, verifikasi
  dokumen, simulasi what-if, asesmen resmi, peringkat & alokasi kuota,
  review/keputusan komite, finalisasi, dan audit trail.
- Halaman **Beasiswa Saya** (`/beasiswa-saya`): mahasiswa hanya melihat data
  sendiri (ownership ditegakkan di backend), staf melihat semua data dengan
  filter mahasiswa, skema, pencarian, dan status seleksi.
- Halaman panduan **Baca Dulu** (`/baca-dulu`) berisi alur 11 tahap, peran,
  penjelasan Fuzzy Tsukamoto, peringkat/kuota, tips, dan FAQ.
- Semua input angka memakai format ribuan Indonesia (mis. `10.000`) melalui
  komponen `NumberInput` yang tetap mengirim nilai numerik murni ke backend.
- Manajemen pengguna (multi-role) dan role/permission per modul.
- Ekspor laporan mengikuti filter aktif.

## Mulai Cepat

Backend:

```bash
cd backend
composer install
copy .env.example .env        # Linux/macOS: cp
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Frontend:

```bash
cd frontend
npm install
copy .env.example .env        # Linux/macOS: cp
npm run dev
```

Buka `http://localhost:5173`.

Akun demo:

| Role                       | Email                        | Password            |
| -------------------------- | ---------------------------- | ------------------- |
| Admin                      | `admin@tsukamoto.test`       | `Admin#12345`       |
| Operator                   | `operator@tsukamoto.test`    | `Operator#12345`    |
| Verifikator                | `verifikator@tsukamoto.test` | `Verifikator#12345` |
| Komite                     | `komite@tsukamoto.test`      | `Komite#12345`      |
| Mahasiswa (profil juara)   | `mahasiswa@tsukamoto.test`   | `Mahasiswa#12345`   |
| Mahasiswa (menengah)       | `budi@tsukamoto.test`        | `Mahasiswa#12345`   |
| Mahasiswa (IPK rendah)     | `eka@tsukamoto.test`         | `Mahasiswa#12345`   |
| Mahasiswa (skor tertinggi) | `kartika@tsukamoto.test`     | `Mahasiswa#12345`   |
| Mahasiswa (penerima)       | `hendra@tsukamoto.test`      | `Mahasiswa#12345`   |

Kata sandi default hasil reset Admin adalah `Password123`. Akun yang direset
wajib mengganti kata sandi sebelum dapat membuka menu lain; aturan ini juga
berlaku di API (`403 password_change_required`).

Seeder menyiapkan 20 mahasiswa contoh, 1 skema beasiswa lengkap dengan
konfigurasi fuzzy (versi terkunci, status pendaftaran terbuka), 11 aplikasi
(8 approved, 2 submitted, 1 draft) beserta dokumen transkrip, 20 skor
perhitungan, dan **asesmen resmi Fuzzy Tsukamoto yang menghasilkan tepat 5
penerima** (1 cadangan, 2 tidak lolos). Status penerima tidak pernah diisi
manual — berasal dari perhitungan skor, peringkat, dan alokasi kuota
fakultas. Detail: [docs/demo-data.md](docs/demo-data.md). Panduan testing
lengkap ada di `docs/dokumentasi.html` bagian 6.

## Pengujian

```bash
cd backend && php artisan test          # 170 test, 3848 assertion
cd backend && ./vendor/bin/pint --test  # gaya kode
cd frontend && npm run build            # build produksi tanpa warning
```

Hasil lengkap: [docs/testing-report.md](docs/testing-report.md).

## Dokumentasi

| Dokumen                                                     | Isi                                                          |
| ----------------------------------------------------------- | ------------------------------------------------------------ |
| [system-analysis.md](docs/system-analysis.md)               | Analisis sistem lama dan cacat yang diperbaiki               |
| [database-design.md](docs/database-design.md)               | Skema tabel, relasi, seeder                                  |
| [business-workflow.md](docs/business-workflow.md)           | Alur bisnis 11 tahap, peran, reset kata sandi, Beasiswa Saya |
| [role-permission-matrix.md](docs/role-permission-matrix.md) | Matriks role/permission & penegakan akses di backend         |
| [demo-data.md](docs/demo-data.md)                           | Akun demo, seeder idempotent, hasil asesmen 5 penerima       |
| [feature-mapping.md](docs/feature-mapping.md)               | Pemetaan fitur lama → baru                                   |
| [architecture.md](docs/architecture.md)                     | Arsitektur, konvensi API, routing, keamanan                  |
| [api-documentation.md](docs/api-documentation.md)           | Endpoint, parameter, contoh request/response                 |
| [installation-guide.md](docs/installation-guide.md)         | Prasyarat, instalasi lokal & produksi                        |
| [development-guide.md](docs/development-guide.md)           | Konvensi kode, menambah fitur/permission                     |
| [testing-report.md](docs/testing-report.md)                 | Hasil uji backend, browser per role, build                   |

## Dukungan & Donasi

Aplikasi ini **gratis untuk digunakan (Free to Use)** dan dapat dimanfaatkan untuk
kebutuhan operasional maupun pembelajaran.

Jika aplikasi ini memberikan manfaat bagi Anda, dukungan melalui donasi sukarela
akan sangat berarti untuk membantu pengembangan, pemeliharaan, serta
penyempurnaan fitur aplikasi di masa mendatang.

Donasi sepenuhnya bersifat sukarela dan tidak diwajibkan untuk menggunakan
aplikasi ini.

**Dukung pengembangan proyek ini melalui Saweria:**

☕ **Saweria:** https://saweria.co/masykuro075

Terima kasih atas dukungan dan apresiasi Anda. Setiap kontribusi sangat berarti
bagi keberlangsungan pengembangan proyek ini.

## Lisensi

Proyek internal. Data mahasiswa pada seeder adalah data fiktif untuk demonstrasi.

## Saran dan Masukan

Kami sangat terbuka terhadap saran, masukan, maupun laporan kendala untuk pengembangan dan penyempurnaan aplikasi ini. Silakan kirimkan pesan Anda melalui email ke eko.alfatindo@gmail.com.
