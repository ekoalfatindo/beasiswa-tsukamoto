# Desain Database — e-Beasiswa Tsukamoto

Database baru: MySQL 8, nama default `tsukamoto_beasiswa`, dibuat 100% melalui
migration Laravel. Database lama (`prosell_tsukamoto_beasiswa`) hanya menjadi
referensi dan tidak disentuh.

## 1. Pemetaan Database Lama → Baru

| Tabel Lama | Tabel Baru | Perubahan |
|---|---|---|
| `users` | `users` | Tetap, ditambah relasi role Spatie, `mahasiswa_id` (portal), dan `must_change_password` |
| `roles`, `permissions`, `model_has_*`, `role_has_permissions` | Nama sama (Spatie 8) | Guard `web`, permission domain diperluas |
| `mahasiswas` | `mahasiswas` | NIM unik, panjang field eksplisit, IPK `decimal(3,2)`, index pencarian, `penghasilan_ortu` unsigned |
| `beasiswas` | `beasiswa_scores` | Satu baris per mahasiswa (unique), skor `decimal(5,2)`, rincian perhitungan JSON, waktu hitung |
| `siswas` | — | Dropped: kosong dan tidak pernah dipakai |
| `products` | — | Dropped: scaffold, tidak ada fitur |
| `cache`, `jobs`, `sessions`, `password_reset_tokens`, `personal_access_tokens` | Nama sama | Infrastruktur framework |

## 2. ERD Ringkas

```text
users ──< model_has_roles >── roles ──< role_has_permissions >── permissions

mahasiswas 1 ──── 1 beasiswa_scores
     │
     └── (dihitung dari ipk + penghasilan_ortu, tanpa tabel program)
```

Tidak ada entitas program beasiswa/approval karena tidak ditemukan pada sistem
lama. Skor adalah hasil turunan (derived data) dari data mahasiswa.

## 3. Tabel `mahasiswas`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | PK, auto increment | |
| `nama` | varchar(80) | not null, index | Nama mahasiswa |
| `nama_pt` | varchar(120) | not null, index | Perguruan tinggi |
| `nim` | varchar(30) | not null, **unique** | Nomor induk mahasiswa |
| `alamat` | varchar(255) | not null | Alamat |
| `telp` | varchar(25) | not null | Telepon/WhatsApp |
| `ipk` | decimal(3,2) | not null, index | 0.00–4.00 |
| `penghasilan_ortu` | bigint unsigned | not null, index | Rupiah per bulan |
| `created_at`, `updated_at` | timestamp | nullable | |

Alasan perubahan:

- **NIM unique**: mencegah duplikasi data mahasiswa yang sama; sistem lama
  membiarkan NIM ganda.
- **`decimal(3,2)`**: IPK presisi dua desimal dan tervalidasi 0–4.
- **Index**: halaman list baru memakai search/sort/filter di server
  (`nama`, `nama_pt`, `ipk`, `penghasilan_ortu`).
- **Tanpa soft delete**: perilaku lama adalah hapus permanen. Skor terkait ikut
  terhapus melalui cascade, sehingga tidak ada data yatim.

## 4. Tabel `beasiswa_scores`

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned | PK | |
| `mahasiswa_id` | bigint unsigned | FK → `mahasiswas.id`, **unique**, on delete cascade | Satu skor per mahasiswa |
| `score` | decimal(5,2) | not null, index | Skor akhir 0.00–100.00 |
| `detail` | json | nullable | Membership, input ternormalisasi, dan kontribusi tiap aturan |
| `calculated_at` | timestamp | not null | Waktu perhitungan terakhir |
| `created_at`, `updated_at` | timestamp | nullable | |

`detail` menyimpan struktur berikut agar hasil dapat diaudit dari UI:

```json
{
  "income_in_millions": 4.5,
  "membership": {
    "ipk": {"rendah": 0, "sedang": 1, "tinggi": 0, "istimewa": 0},
    "penghasilan": {"rendah": 0, "sedang": 1, "tinggi": 0}
  },
  "rules": [
    {"ipk": "sedang", "penghasilan": "sedang", "output": 40, "alpha": 1, "weighted": 40}
  ]
}
```

Alasan perubahan dari tabel `beasiswas` lama:

- Unique `mahasiswa_id` menghilangkan duplikasi akibat `updateOrCreate` yang salah.
- `decimal(5,2)` memberi skala 0–100 yang konsisten.
- `detail` dan `calculated_at` menambah transparansi/audit yang tidak ada di lama.
- FK cascade memastikan penghapusan mahasiswa tidak meninggalkan skor yatim.

## 5. Tabel RBAC

Menggunakan struktur standar `spatie/laravel-permission` 8:

- `roles`, `permissions`, `model_has_roles`, `model_has_permissions`,
  `role_has_permissions`.
- Guard default `web` (sesuai `config/auth.php`), autentikasi API memakai Sanctum.
- Cache permission di-reset pada seeder (`php artisan permission:cache-reset`).

### Daftar permission

Total **31 permission** dikelola `RolePermissionSeeder`. Selain permission data
mahasiswa/skor/pengguna/role, modul DSS menambah `scheme-*`, `fuzzy-config`,
`rule-manage`, `application-list`, `verification-verify`, `simulation-run`,
`assessment-list`, `assessment-run`, `committee-review`, `committee-decide`,
`audit-view`, serta `analysis-reset`. Matriks lengkap: `role-permission-matrix.md`.

### Role default

| Role | Permission |
|---|---|
| **Admin** | Semua 31 permission |
| **Operator** | 9 permission: data mahasiswa (kecuali hapus), skor, verifikasi, ekspor |
| **Verifikator** | 3: `scheme-list`, `application-list`, `verification-verify` |
| **Komite** | 6: skema, aplikasi, simulasi, asesmen (baca), review, keputusan |
| **Mahasiswa** | 1: `scheme-list` — seluruh akses portal memakai `users.mahasiswa_id` |

Operator tidak dapat menghapus mahasiswa, mengelola pengguna, atau mengubah role.
Role Mahasiswa tidak memiliki akses ke endpoint staf (`mahasiswas`,
`beasiswa-scores`, `applications`, `users`, `audit-logs`); data yang dilihat hanya
miliknya sendiri lewat `users.mahasiswa_id`. Ini menerapkan least privilege yang
tidak dimiliki sistem lama (semua pengguna = Admin).

## 6. Aturan Integritas

1. `mahasiswas.nim` unik (validasi Form Request + unique index).
2. `beasiswa_scores.mahasiswa_id` unik + cascade.
3. `ipk` 0–4 divalidasi di Form Request dan dibatasi oleh tipe decimal.
4. `penghasilan_ortu` bilangan bulat ≥ 0.
5. Penghapusan role ditolak jika masih dipakai user.
6. Penghapusan akun sendiri ditolak.
7. Skor dihitung dalam transaksi; upsert per mahasiswa.
8. Tidak ada kolom status approval karena alur tersebut tidak ada di sistem lama.

## 7. Seeder dan Data Demo

- `RolePermissionSeeder`: 31 permission, 5 role (Admin, Operator, Verifikator,
  Komite, Mahasiswa), serta akun staf demo (`admin@`, `operator@`, `verifikator@`,
  `komite@tsukamoto.test`).
- `MahasiswaSeeder`: 20 mahasiswa realistis lintas 4 fakultas + 5 akun portal
  mahasiswa (`mahasiswa@`, `budi@`, `eka@`, `kartika@`, `hendra@tsukamoto.test`).
- `BeasiswaScoreSeeder`: skor 12 aturan legacy, dihitung memakai service yang sama
  dengan aplikasi (bukan angka hardcoded).
- `ScholarshipSchemeSeeder`: skema `PRESTASI` lengkap (kriteria, variabel, MF,
  9 rule, kuota, versi terkunci).
- `DemoApplicationSeeder`: 11 aplikasi + nilai kriteria + dokumen transkrip.
- `DemoAssessmentSeeder`: asesmen resmi Fuzzy Tsukamoto; melempar
  `RuntimeException` bila jumlah penerima bukan 5.

Rincian akun dan hasil perhitungan ada di `demo-data.md`. Seluruh seeder
idempotent (`firstOrCreate`/`updateOrCreate`) agar aman dijalankan ulang.

## 8. Catatan Migrasi Data Lama (opsional)

Aplikasi baru tidak otomatis membaca database lama. Bila data lama ingin dibawa:

1. Export `mahasiswas` lama (100 baris) ke CSV.
2. Impor melalui `php artisan db:seed --class=LegacyMahasiswaSeeder` setelah
   menyalin CSV ke `database/data/` (tidak disertakan karena data demo Faker).
3. Jalankan `POST /api/v1/beasiswa-scores/recalculate` atau menu **Perhitungan →
   Hitung Ulang** untuk membentuk skor baru.

Skor lama tidak disalin karena algoritma lama memiliki cacat unit dan duplikasi
(lihat `system-analysis.md` §5.2). Perbandingan skor lama vs baru dapat dilakukan
setelah impor, dengan catatan skala baru 0–100.
## 9. Modul DSS — Skema & Seleksi Beasiswa

Modul DSS menambah 15 tabel dalam 5 grup, seluruhnya berelasi ke
`scholarship_schemes` sebagai agregat root.

### 9.1 Konfigurasi Skema

| Tabel | Isi |
|---|---|
| `scholarship_schemes` | Data skema: code unik, tahun akademik, periode, kuota, status workflow (`draft`→`open_registration`→`closed`→`under_review`→`finalized`/`published`), `current_version` |
| `scholarship_scheme_versions` | Snapshot konfigurasi per versi (`configuration` JSON + `checksum` SHA-256), status `draft`/`approved`/`locked` |
| `scholarship_criteria` | Kriteria penilaian: tipe data, `source` (`application`/`mahasiswa`), flag `is_fuzzy_input`, `is_eligibility_filter`, `requires_document`, `category_options` |
| `scholarship_quotas` | Kuota bertingkat per `scope` (`total`, `fakultas`, `program_studi`, …) + `scope_value` |

### 9.2 Konfigurasi Fuzzy

| Tabel | Isi |
|---|---|
| `fuzzy_variables` | Variabel linguistik (`role`: input/output, `domain_min/max`, `normalization`) |
| `fuzzy_membership_functions` | Fungsi keanggotaan per variabel: `linear_up`, `linear_down`, `triangular`, `trapezoidal` + `parameters` JSON. Output fuzzy wajib monoton (`linear_*`) agar inverse Tsukamoto terdefinisi unik |
| `fuzzy_rules` | Rule inferensi: `operator` AND/OR, `priority`, `output_membership_function_id`, `is_active`, `version` |
| `fuzzy_rule_conditions` | Kondisi rule → variabel + fuzzy set (unique per rule+variabel) |

### 9.3 Pendaftaran & Dokumen

| Tabel | Isi |
|---|---|
| `scholarship_applications` | Aplikasi per (skema, mahasiswa) — unique; `application_number`, status workflow, verifikator |
| `scholarship_application_values` | Nilai kriteria per aplikasi (unique application+criteria) |
| `scholarship_documents` | Berkas unggahan (path privat, mime, ukuran, status verifikasi) |
| `scholarship_document_verifications` | Riwayat verifikasi dokumen |

`users.mahasiswa_id` (nullable FK) menghubungkan akun Mahasiswa ke record
`mahasiswas`; `mahasiswas` ditambah `fakultas`, `program_studi`, `semester`.

`users.must_change_password` (boolean, default `false`, migrasi
`2026_12_02_000000_add_must_change_password_to_users_table`) menandai akun yang
kata sandinya direset Admin ke `Password123`. Selama bernilai `true`, middleware
`password.changed` hanya mengizinkan `/auth/me`, `/auth/logout`, dan
`/auth/change-password`.

### 9.4 Simulasi, Asesmen & Seleksi

| Tabel | Isi |
|---|---|
| `fuzzy_simulations` + `fuzzy_simulation_results` | What-if analysis terisolasi dari data produksi (snapshot konfigurasi, peringkat hasil) |
| `scholarship_assessments` | Run inferensi resmi: snapshot konfigurasi + input, status `running`/`completed`/`failed` |
| `scholarship_assessment_results` | Skor Tsukamoto + status seleksi per aplikasi (`recommended`/`reserve`/`not_recommended`/`no_applicable_rule`) |
| `scholarship_rankings` | Peringkat final + flag `is_tie` |
| `scholarship_quota_allocations` | Alokasi kuota per aplikasi: `status`, `scope_detail` (JSON scope yang dipakai), `allocated_at` |
| `committee_reviews` | Review komite per asesmen (unique assessment+user) |
| `committee_decisions` | Keputusan akhir per aplikasi (before/after rank & score untuk audit) |

### 9.5 Audit

`audit_logs`: actor, action, entity, before/after JSON, reason, IP — dipakai
`AuditTrailService` untuk seluruh mutasi DSS.

### 9.6 Catatan Teknis

- Beberapa unique index diberi nama eksplisit (`sar_assessment_application_unique`,
  `sqa_assessment_application_unique`, `sav_application_criteria_unique`) karena
  nama auto-generate Laravel melebihi batas 64 karakter MySQL.
- Migrasi `2026_11_29_130000_add_scope_detail_to_quota_allocations` menambah
  kolom `scope_detail` (JSON, nullable) pada `scholarship_quota_allocations`
  untuk mencatat scope kuota yang dikonsumsi tiap alokasi.
- Snapshot JSON (`configuration_snapshot`, `input_snapshot`) menjamin hasil
  asesmen/simulasi historis tidak berubah walau konfigurasi diedit kemudian.
- Role default bertambah: **Verifikator** (verifikasi dokumen) dan **Komite**
  (review, keputusan, finalisasi). Mahasiswa mendapat `scheme-list` untuk portal.
