# Data Demo & Reproduksi Hasil — e-Beasiswa Tsukamoto

Dokumen ini menjelaskan data demo yang dibuat seeder, akun yang tersedia, dan
bukti bahwa penerima beasiswa ditentukan oleh perhitungan Fuzzy Tsukamoto —
bukan status manual.

## 1. Cara Menyiapkan

```bash
cd backend
php artisan migrate:fresh --seed   # instalasi baru
# atau, pada database yang sudah ada:
php artisan db:seed
```

Urutan seeder (`DatabaseSeeder`):

1. `RolePermissionSeeder` — 31 permission, 5 role, akun staf.
2. `MahasiswaSeeder` — 20 mahasiswa + 5 akun portal mahasiswa.
3. `BeasiswaScoreSeeder` — skor 12 aturan legacy untuk seluruh mahasiswa.
4. `ScholarshipSchemeSeeder` — skema `PRESTASI` lengkap (kriteria, variabel,
   membership function, 9 rule, kuota fakultas, versi terkunci, status
   `open_registration`).
5. `DemoApplicationSeeder` — 11 aplikasi + nilai kriteria + dokumen transkrip.
6. `DemoAssessmentSeeder` — asesmen resmi Fuzzy Tsukamoto.

Semua seeder idempotent: dijalankan ulang tidak menggandakan data. Bila asesmen
resmi sudah ada, `DemoAssessmentSeeder` tidak menjalankan ulang.

## 2. Akun Demo

| Role | Email | Kata sandi | Terhubung ke |
|---|---|---|---|
| Admin | `admin@tsukamoto.test` | `Admin#12345` | — |
| Operator | `operator@tsukamoto.test` | `Operator#12345` | — |
| Verifikator | `verifikator@tsukamoto.test` | `Verifikator#12345` | — |
| Komite | `komite@tsukamoto.test` | `Komite#12345` | — |
| Mahasiswa | `mahasiswa@tsukamoto.test` | `Mahasiswa#12345` | Ahmad Fauzi (2210421001) |
| Mahasiswa | `budi@tsukamoto.test` | `Mahasiswa#12345` | Budi Santoso (2210421002) |
| Mahasiswa | `eka@tsukamoto.test` | `Mahasiswa#12345` | Eka Putri (2210421005) |
| Mahasiswa | `kartika@tsukamoto.test` | `Mahasiswa#12345` | Kartika Dewi (2210321001) |
| Mahasiswa | `hendra@tsukamoto.test` | `Mahasiswa#12345` | Hendra Wijaya (2210111003) |

Kata sandi default hasil reset Admin adalah `Password123`. Akun yang direset
wajib mengganti kata sandi sebelum membuka endpoint selain
`/auth/me`, `/auth/logout`, dan `/auth/change-password`.

## 3. Isi Data

- **20 mahasiswa** tersebar di 4 fakultas (Teknik, Ekonomi, Ilmu Sosial,
  Kedokteran) dengan variasi IPK 2,20–3,90 dan penghasilan Rp1,0–10,5 juta.
- **11 aplikasi** pada skema `PRESTASI`:
  - 8 berstatus `approved` (menjadi kandidat asesmen),
  - 2 `submitted` (menunggu verifikasi),
  - 1 `draft`.
- Setiap aplikasi memiliki nilai kriteria `transkrip` dan dokumen PDF nyata pada
  disk `local` sehingga alur unduh/verifikasi dapat diuji.
- Skema memiliki kuota total **5** + cadangan **1**, dengan kuota fakultas
  Teknik 2, Ekonomi 1, Ilmu Sosial 1, Kedokteran 1.

## 4. Hasil Asesmen Resmi (konfigurasi demo)

Dihitung oleh `AssessmentService`: fuzzifikasi → evaluasi rule → inferensi
Tsukamoto → defuzzifikasi → peringkat → alokasi kuota.

| Rank | Mahasiswa | NIM | Skor | Status |
|---|---|---|---|---|
| 1 | Kartika Dewi | 2210321001 | 95,00 | Lolos (recommended) |
| 2 | Citra Lestari | 2210421003 | 95,00 | Lolos |
| 3 | Siti Aminah | 2210451003 | 95,00 | Lolos |
| 4 | Hendra Wijaya | 2210111003 | 95,00 | Lolos |
| 5 | Ahmad Fauzi | 2210421001 | 83,75 | Lolos |
| 6 | Putri Utami | 2210451001 | 77,00 | Cadangan (reserve) |
| 7 | Farhan Maulana | 2210111001 | 72,50 | Tidak Lolos |
| 8 | Budi Santoso | 2210421002 | 41,55 | Tidak Lolos |

Empat kandidat dengan skor 95,00 diurutkan oleh tie-breaker skema (IPK
menurun). Alokasi kuota fakultas menghasilkan tepat **5 penerima**; kandidat
berikutnya menjadi cadangan, sisanya tidak lolos.

`DemoAssessmentSeeder` memverifikasi hasil dan melempar `RuntimeException` bila
jumlah penerima bukan 5, sehingga data demo tidak dapat bertentangan dengan
perhitungan.

## 5. Melihat Hasil di Aplikasi

- Mahasiswa (`mahasiswa@`, `kartika@`, `hendra@`) membuka **Beasiswa Saya**:
  hanya melihat skor, peringkat, status seleksi, dan keputusan miliknya.
- `eka@` belum memiliki aplikasi sehingga daftarnya kosong.
- Staf (Admin/Operator/Verifikator/Komite) melihat seluruh 11 pendaftar dan
  dapat memfilter `status=approved` untuk melihat 8 kandidat asesmen.

## 6. Mengulang Data Demo

- **Tanpa menghapus konfigurasi**: gunakan menu **Reset Data Analisis**
  (Admin) untuk mengosongkan aplikasi, asesmen, peringkat, dan dokumen, lalu
  jalankan `php artisan db:seed --class=DemoApplicationSeeder` dan
  `--class=DemoAssessmentSeeder`.
- **Instalasi bersih**: `php artisan migrate:fresh --seed`.

## 7. Verifikasi Otomatis

`tests/Feature/DemoDataSeederTest.php` memastikan:

- minimal 10 mahasiswa demo,
- asesmen berstatus `completed` dengan 8 ranking,
- tepat 5 `recommended`, 1 `reserve`, 2 `not_recommended`,
- setiap ranking memiliki baris hasil perhitungan dengan skor menurun,
- akun mahasiswa hanya melihat hasilnya sendiri, staf melihat seluruh pendaftar,
- seeder asesmen idempotent (dijalankan ulang tidak menambah asesmen).
