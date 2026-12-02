# API Documentation — e-Beasiswa Tsukamoto

Seluruh endpoint berada di bawah `/api/v1` pada backend Laravel. API hanya menerima
dan mengembalikan JSON, kecuali endpoint ekspor yang mengembalikan file XLSX.

- Base URL pengembangan: `http://127.0.0.1:8000/api/v1`
- Autentikasi: `Authorization: Bearer <token>` (Sanctum personal access token, 24 jam)
- Header yang disarankan: `Accept: application/json`
- Pesan `message` dan `errors` berbahasa Indonesia.

## 1. Format Respons

### Sukses

```json
{
  "success": true,
  "message": "Data mahasiswa berhasil disimpan.",
  "data": { "id": 1, "nama": "Budi Santoso" }
}
```

### Sukses dengan pagination

```json
{
  "success": true,
  "message": "Data berhasil diambil.",
  "data": [],
  "meta": {
    "current_page": 1,
    "last_page": 12,
    "per_page": 10,
    "total": 120,
    "from": 1,
    "to": 10
  }
}
```

### Error

```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": {
    "nim": ["NIM sudah terdaftar."]
  }
}
```

| Status | Kapan |
|---|---|
| 200 | Permintaan berhasil |
| 201 | Data baru dibuat |
| 401 | Token tidak ada/kedaluwarsa |
| 403 | Role tidak memiliki permission |
| 404 | Data/endpoint tidak ditemukan |
| 422 | Validasi gagal |
| 429 | Login melebihi 5 percobaan per menit |
| 500 | Kesalahan server (tanpa stack trace saat `APP_DEBUG=false`) |

Semua respons error dari route `api/*` selalu JSON, termasuk saat klien tidak
mengirim header `Accept: application/json`.

## 2. Autentikasi

| Method | Endpoint | Akses |
|---|---|---|
| POST | `/auth/login` | publik, throttle 5/menit per email+IP |
| POST | `/auth/forgot-password` | publik, throttle 5/menit per email+IP |
| POST | `/auth/reset-password` | publik, throttle 10/menit per IP |
| POST | `/auth/change-password` | token aktif, throttle 5/menit per pengguna+IP |
| POST | `/auth/logout` | token aktif |
| GET | `/auth/me` | token aktif |

### POST `/auth/login`

```json
{
  "email": "admin@tsukamoto.test",
  "password": "Admin#12345"
}
```

Respons `200`:

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "token_type": "Bearer",
    "expires_at": "2026-11-30T07:06:04+00:00",
    "user": {
      "id": 1,
      "name": "Administrator",
      "email": "admin@tsukamoto.test",
      "roles": ["Admin"],
      "permissions": ["mahasiswa-list", "..."]
    }
  }
}
```

Email/password salah → `422` dengan `errors.email` = "Email atau password salah."
Percobaan ke-6 dalam satu menit → `429`.

### POST `/auth/logout`

Mencabut token yang sedang dipakai. Respons `200` dengan `message` "Logout berhasil."
dan `data` tidak ada.

### GET `/auth/me`

Mengembalikan profil pengguna beserta role dan permission terbaru.

### POST `/auth/change-password`

Mengubah kata sandi akun sendiri. Tersedia untuk seluruh role.

```json
{
  "current_password": "Admin#12345",
  "password": "SandiBaru#2026",
  "password_confirmation": "SandiBaru#2026"
}
```

- `current_password` wajib benar → `422` pada `errors.current_password`
  ("Kata sandi saat ini tidak sesuai.").
- Password baru minimal 8 karakter, memuat huruf dan angka, serta harus berbeda
  dari kata sandi saat ini (`422` bila sama).
- Respons `200` berisi `message` "Kata sandi berhasil diperbarui. Sesi lain telah
  diakhiri." dan `data: null`.
- Token yang dipakai untuk permintaan ini tetap aktif; token sesi lain milik
  pengguna dicabut. Kata sandi disimpan sebagai hash (cast `hashed`).
- Aktivitas dicatat ke `audit_logs` (`user.password_changed`).
- Melebihi 5 permintaan per menit untuk pengguna+IP yang sama → `429`.
- Jika `must_change_password` bernilai `true`, hanya endpoint ini (bersama
  `/auth/me` dan `/auth/logout`) yang dapat diakses sampai kata sandi diganti.
  Endpoint lain → `403` dengan `code: "password_change_required"`.

### POST `/auth/forgot-password`

```json
{ "email": "admin@tsukamoto.test" }
```

Memakai password broker Laravel. Respons **selalu sama** untuk email terdaftar maupun
tidak terdaftar (mencegah email enumeration):

```json
{
  "success": true,
  "message": "Jika email tersebut terdaftar, tautan reset kata sandi telah dikirim. Silakan periksa kotak masuk Anda."
}
```

Token disimpan pada tabel `password_reset_tokens`, hanya berlaku satu kali dan
kedaluwarsa setelah 60 menit. Tautan pada email mengarah ke
`{FRONTEND_URL}/reset-password?token=...&email=...` (diatur `FRONTEND_URL`).
Email berformat salah → `422` pada `errors.email`; melebihi batas → `429`.

### POST `/auth/reset-password`

```json
{
  "email": "admin@tsukamoto.test",
  "token": "<token dari email>",
  "password": "SandiBaru#123",
  "password_confirmation": "SandiBaru#123"
}
```

- Password minimal 8 karakter dan memuat huruf serta angka.
- Token tidak valid/kedaluwarsa/sudah dipakai → `422` dengan pesan generik
  "Tautan reset kata sandi tidak valid atau sudah kedaluwarsa…" (tidak membocorkan
  status akun).
- Saat berhasil, seluruh token API pengguna dicabut sehingga sesi lama berakhir.

## 3. Dashboard

### GET `/dashboard`

Akses: semua pengguna terautentikasi.

```json
{
  "success": true,
  "message": "Data dashboard berhasil diambil.",
  "data": {
    "stats": {
      "total_mahasiswa": 120,
      "ipk_tinggi": 31,
      "penghasilan_prioritas": 64,
      "sudah_dihitung": 120,
      "rata_rata_skor": 56.42
    },
    "score_distribution": [
      { "label": "0–20", "count": 17, "percentage": 14 },
      { "label": "21–40", "count": 13, "percentage": 11 },
      { "label": "41–60", "count": 29, "percentage": 24 },
      { "label": "61–80", "count": 44, "percentage": 37 },
      { "label": "81–100", "count": 17, "percentage": 14 }
    ],
    "top_scores": [
      { "rank": 1, "score": 95.0, "mahasiswa": { "id": 61, "nama": "Galih Setiawan" } }
    ],
    "recent_mahasiswa": [],
    "last_calculated_at": "2026-11-29T07:05:00+00:00"
  }
}
```

`recent_mahasiswa` menyertakan `score` terbaru (null jika belum dihitung).

### Dashboard mahasiswa

Jika pengguna memiliki `users.mahasiswa_id`, respons berisi data miliknya sendiri:

```json
{
  "success": true,
  "message": "Data dashboard mahasiswa berhasil diambil.",
  "data": {
    "mode": "student",
    "mahasiswa": {
      "id": 1, "nama": "Ahmad Fauzi", "nim": "2210421001",
      "ipk": 3.85, "penghasilan_ortu": 2500000,
      "score": { "score": 88.4, "calculated_at": "2026-12-02T03:00:00+00:00" }
    },
    "applications": [
      {
        "id": 3, "application_number": "APP-PRESTASI-26-0001",
        "scheme": { "id": 1, "code": "PRESTASI", "name": "Beasiswa Prestasi…" },
        "score": 83.75, "rank": 5, "is_tie": false,
        "selection_status": "recommended", "selection_label": "Lolos",
        "decision": null
      }
    ],
    "open_scheme_count": 1
  }
}
```

`stats`, `top_scores`, dan `recent_mahasiswa` tidak dikirim pada mode mahasiswa
sehingga data mahasiswa lain tidak bocor.

## 4. Data Mahasiswa

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/mahasiswas` | `mahasiswa-list` |
| POST | `/mahasiswas` | `mahasiswa-create` |
| GET | `/mahasiswas/{id}` | `mahasiswa-list` |
| PUT/PATCH | `/mahasiswas/{id}` | `mahasiswa-edit` |
| DELETE | `/mahasiswas/{id}` | `mahasiswa-delete` |
| GET | `/mahasiswas/export` | `report-export` |

### GET `/mahasiswas`

Query string:

| Parameter | Default | Keterangan |
|---|---|---|
| `q` | — | Cari pada nama, NIM, atau nama PT |
| `ipk_min` | — | Filter IPK ≥ nilai |
| `penghasilan_max` | — | Filter penghasilan ≤ nilai (Rupiah) |
| `sort` | `nama` | `nama`, `ipk`, `penghasilan_ortu`, `created_at` |
| `direction` | `asc` | `asc` atau `desc` |
| `page` | 1 | Halaman |
| `per_page` | 10 | 1–100 |

Item data:

```json
{
  "id": 61,
  "nama": "Galih Setiawan",
  "nama_pt": "Universitas Airlangga",
  "nim": "4939639127",
  "alamat": "Jl. ...",
  "telp": "0812...",
  "ipk": 3.53,
  "penghasilan_ortu": 500000,
  "score": { "score": 95.0, "calculated_at": "2026-11-29T07:05:00+00:00" },
  "created_at": "2026-11-29T06:23:00+00:00",
  "updated_at": "2026-11-29T06:23:00+00:00"
}
```

### POST `/mahasiswas`

```json
{
  "nama": "Budi Santoso",
  "nama_pt": "Universitas Indonesia",
  "nim": "1234567890",
  "alamat": "Jl. Merdeka No. 10, Jakarta",
  "telp": "+62 812-3456-7890",
  "ipk": 3.1,
  "penghasilan_ortu": 3250000
}
```

Validasi: nama ≤ 80, nama_pt ≤ 120, NIM unik ≤ 30, alamat ≤ 255, telepon
6–25 karakter (`0-9 + - ( ) . spasi`), IPK 0–4, penghasilan integer ≥ 0.
Skor Fuzzy Tsukamoto dihitung langsung dan disertakan pada respons `201`.

### PUT `/mahasiswas/{id}`

Body sama dengan POST. NIM unik mengecualikan ID sendiri. Skor selalu dihitung ulang.

### DELETE `/mahasiswas/{id}`

Menghapus mahasiswa dan skornya (FK cascade). Respons `200`:

```json
{ "success": true, "message": "Data mahasiswa berhasil dihapus." }
```

### GET `/mahasiswas/export`

Mengembalikan XLSX dengan filter `q`, `ipk_min`, dan `penghasilan_max` yang sama
seperti daftar. Header:

```text
Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
Content-Disposition: attachment; filename=data-mahasiswa-20261129-071305.xlsx
```

Kolom: Nama Mahasiswa, Perguruan Tinggi, NIM, IPK, Alamat, Telepon,
Penghasilan Orang Tua.

## 5. Perhitungan Beasiswa

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/beasiswa-scores` | `beasiswa-list` |
| POST | `/beasiswa-scores/recalculate` | `beasiswa-calculate` |
| GET | `/beasiswa-scores/export` | `report-export` |

### GET `/beasiswa-scores`

Query: `q`, `page`, `per_page` (1–100), `sort` (`score` default, `calculated_at`),
`direction` (`desc` default). Urutan skor menurun dengan nomor `rank`.

```json
{
  "id": 61,
  "score": 95.0,
  "rank": 1,
  "detail": {
    "income_in_millions": 0.5,
    "membership": {
      "ipk": { "rendah": 0, "sedang": 0, "tinggi": 0, "istimewa": 1 },
      "penghasilan": { "rendah": 1, "sedang": 0, "tinggi": 0 }
    },
    "rules": [
      { "ipk": "istimewa", "penghasilan": "rendah", "output": 95, "alpha": 1, "weighted": 95 }
    ]
  },
  "calculated_at": "2026-11-29T07:05:00+00:00",
  "mahasiswa": { "id": 61, "nama": "Galih Setiawan", "nim": "4939639127", "...": "..." }
}
```

`detail.rules` berisi 12 aturan dengan `alpha = min(μ_ipk, μ_penghasilan)`,
`output` konstan (20/15/10, 50/40/30, 75/65/55, 95/85/75), dan `weighted = alpha × output`.
`detail.membership` memuat derajat keanggotaan tiap himpunan, dan
`income_in_millions` adalah penghasilan setelah dinormalisasi ke juta rupiah.

### POST `/beasiswa-scores/recalculate`

Tanpa body. Menghitung ulang seluruh mahasiswa per chunk dalam transaksi.

```json
{
  "success": true,
  "message": "Perhitungan selesai untuk 120 mahasiswa.",
  "data": { "count": 120 }
}
```

### GET `/beasiswa-scores/export`

XLSX peringkat, mengikuti pencarian aktif. Kolom: data mahasiswa + Skor,
Peringkat, Waktu Hitung. Nama file `skor-beasiswa-YYYYMMDD-HHMMSS.xlsx`.

Pada UI, kedua endpoint ekspor ditampilkan sebagai tombol ikon (`Download`)
tanpa label teks; fungsi ekspor dijelaskan melalui tooltip saat hover/fokus.
Endpoint, filter, dan berkas yang dihasilkan tidak berubah.

## 6. Manajemen Pengguna (Admin)

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/users` | `user-list` |
| POST | `/users` | `user-create` |
| GET | `/users/{id}` | `user-list` |
| PUT/PATCH | `/users/{id}` | `user-edit` |
| DELETE | `/users/{id}` | `user-delete` |
| POST | `/users/{id}/reset-password` | `user-reset-password` |
| POST | `/users/{id}/reset-default` | `user-reset-password` |
| POST | `/users/reset-default` | `user-reset-password` |

`GET /users` mendukung `q` (nama/email), `page`, `per_page`. Item menyertakan
`roles` dan `permissions` hasil gabungan role.

`POST /users`:

```json
{
  "name": "Operator Baru",
  "email": "operator2@tsukamoto.test",
  "password": "Rahasia#123",
  "roles": ["Operator"]
}
```

Validasi: email unik, password ≥ 8, minimal satu role yang ada (guard `web`).
Pada `PUT`, `password` opsional (kosongkan untuk mempertahankan password lama).

Aturan keamanan:

- Pengguna tidak dapat menghapus akunnya sendiri.
- Admin terakhir tidak dapat dihapus atau diturunkan rolenya.
- Menghapus pengguna mencabut seluruh tokennya.

### POST `/users/{id}/reset-password`

Reset kata sandi oleh administrator (throttle 10/menit per pengguna+IP):

```json
{
  "confirm_email": "operator2@tsukamoto.test",
  "password": "SandiBaru#123",
  "password_confirmation": "SandiBaru#123"
}
```

- `confirm_email` wajib sama dengan email akun tujuan (proteksi reset pada akun
  yang salah); ketidaksesuaian → `422`.
- Password di-hash oleh cast `hashed`; kata sandi mentah tidak pernah disimpan,
  dicatat pada log, atau dikembalikan pada respons.
- Sesi aktif pengguna tujuan dicabut (kecuali reset pada akun sendiri).
- Setiap reset dicatat ke `audit_logs` (`user.password_reset`).
- Respons `200` hanya berisi `id`, `name`, dan `email` pengguna.

Di UI, endpoint ini dipakai oleh halaman **Reset Password Pengguna**
(`/reset-password-admin`) yang hanya tampil di sidebar untuk pengguna dengan
permission `user-reset-password` (Admin). Daftar akun pada halaman tersebut
memakai `GET /users` sehingga memerlukan `user-list`.

### POST `/users/{id}/reset-default`

Reset satu akun ke kata sandi default **`Password123`** dan wajibkan
penggantian kata sandi saat login berikutnya:

```json
{ "confirm_email": "operator2@tsukamoto.test" }
```

- `confirm_email` wajib sama dengan email akun target; beda → `422`.
- Kata sandi default di-hash dan **tidak pernah** dikembalikan/di-log.
- `must_change_password` diset `true`; sesi target dicabut (kecuali reset akun
  sendiri).
- Audit: `user.password_reset_default`.
- Respons `200`: `data.must_change_password = true`.

### POST `/users/reset-default`

Reset massal seluruh akun ke kata sandi default (throttle 10/menit):

```json
{ "confirmation": "RESET" }
```

- Konfirmasi literal `RESET`; nilai lain → `422`.
- Semua akun **kecuali akun pelaku** direset; jumlah dan email pelaku
  dikembalikan pada `data.accounts_reset` dan `data.excluded_account`.
- Berjalan dalam satu transaksi; audit `user.password_reset_default_bulk`.
- Akun pelaku tidak direset agar Admin tidak terkunci dari aplikasi.

## 7. Role & Permission (Admin)

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/roles` | `role-list` |
| POST | `/roles` | `role-create` |
| GET | `/roles/{id}` | `role-list` |
| PUT/PATCH | `/roles/{id}` | `role-edit` |
| DELETE | `/roles/{id}` | `role-delete` |
| GET | `/permissions` | `role-list` |

`GET /roles` mengembalikan seluruh role (tanpa pagination) dengan `permissions`
dan `users_count`.

`POST /roles`:

```json
{
  "name": "Verifikator",
  "permissions": ["mahasiswa-list", "beasiswa-list", "report-export"]
}
```

- Nama role unik.
- Permission harus terdaftar (guard `web`).
- Role **Admin** tidak dapat dihapus dan wajib mempertahankan seluruh permission.
- Role yang masih dipakai pengguna tidak dapat dihapus (`422`).
- `GET /permissions` mengembalikan 31 permission domain.

## 8. Matriks Permission

| Permission | Admin | Operator | Verifikator | Komite | Mahasiswa |
|---|:---:|:---:|:---:|:---:|:---:|
| `mahasiswa-list` / `create` / `edit` | ✓ | ✓ | — | — | — |
| `mahasiswa-delete` | ✓ | — | — | — | — |
| `beasiswa-list` / `beasiswa-calculate` / `report-export` | ✓ | ✓ | — | — | — |
| `user-*`, `role-*`, `user-reset-password`, `analysis-reset` | ✓ | — | — | — | — |
| `scheme-list` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `scheme-create` / `scheme-edit` / `scheme-approve` | ✓ | — | — | — | — |
| `fuzzy-config` / `rule-manage` | ✓ | — | — | — | — |
| `application-list` | ✓ | ✓ | ✓ | ✓ | — |
| `verification-verify` | ✓ | ✓ | ✓ | — | — |
| `simulation-run` | ✓ | — | — | ✓ | — |
| `assessment-list` | ✓ | ✓ | — | ✓ | — |
| `assessment-run` | ✓ | — | — | — | — |
| `committee-review` / `committee-decide` | ✓ | — | — | ✓ | — |
| `audit-view` | ✓ | — | — | — | — |

Matriks lengkap, lapisan penegakan (middleware, policy, FormRequest, scope
kepemilikan), dan prosedur menambah permission ada di
[role-permission-matrix.md](role-permission-matrix.md).

Role **Mahasiswa** hanya memiliki `scheme-list`. Portal `my/*` dan
`/scholarship-results` memakai `users.mahasiswa_id` untuk scope kepemilikan;
role ini tidak dapat membuka data mahasiswa lain, skor global, pengguna, audit,
maupun konfigurasi DSS.

## 9. Contoh cURL

```bash
# Login
curl -s http://127.0.0.1:8000/api/v1/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@tsukamoto.test","password":"Admin#12345"}'

# Daftar mahasiswa dengan filter
curl -s "http://127.0.0.1:8000/api/v1/mahasiswas?q=adit&ipk_min=3&sort=ipk&direction=desc" \
  -H "Authorization: Bearer <token>" -H "Accept: application/json"

# Hitung ulang semua skor
curl -s -X POST http://127.0.0.1:8000/api/v1/beasiswa-scores/recalculate \
  -H "Authorization: Bearer <token>" -H "Accept: application/json"

# Ekspor XLSX
curl -s -o data-mahasiswa.xlsx "http://127.0.0.1:8000/api/v1/mahasiswas/export" \
  -H "Authorization: Bearer <token>"
```
## 10. Modul DSS — Skema, Fuzzy, Seleksi

Modul DSS mengimplementasikan *Fuzzy Tsukamoto* untuk seleksi beasiswa. Alur:
konfigurasi skema → kriteria & variabel fuzzy → rules → persetujuan versi →
pendaftaran mahasiswa → verifikasi → simulasi → asesmen (inferensi) →
peringkat & alokasi kuota → review & keputusan komite → finalisasi.

Semua endpoint di bawah memerlukan token Bearer. Route parameter `{scheme}`,
`{application}`, dst. adalah id numerik.

### 10.1 Skema Beasiswa

| Method | Endpoint | Permission | Keterangan |
|---|---|---|---|
| GET | `/schemes` | `scheme-list` | List skema (pagination, `search`, `status`, `academic_year`) |
| POST | `/schemes` | `scheme-create` | Buat skema (code unik, quota, periode, eligibility JSON) |
| GET | `/schemes/{id}` | `scheme-list` | Detail + relasi (criteria, variables+MF, rules, quotas, versions) |
| PUT | `/schemes/{id}` | `scheme-edit` | Ubah data skema |
| POST | `/schemes/{id}/transition` | `scheme-edit` | Transisi status: `{status}` (draft→open_registration→…→finalized/published) |
| POST | `/schemes/{id}/versions` | `scheme-edit` | Snapshot konfigurasi → versi baru `{notes}` |
| POST | `/schemes/{id}/versions/{vid}/approve` | `scheme-approve` | Setujui versi (checksum tersimpan) |
| POST | `/schemes/{id}/versions/{vid}/lock` | `scheme-approve` | Kunci versi (immutable) |
| GET | `/schemes/{id}/validate` | `scheme-list` | Validasi konfigurasi fuzzy (error/warning per rule & MF) |

### 10.2 Kriteria

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/schemes/{id}/criteria` | `scheme-list` |
| POST | `/schemes/{id}/criteria` | `scheme-edit` |
| PUT | `/criteria/{id}` | `scheme-edit` |
| DELETE | `/criteria/{id}` | `scheme-edit` |

Kriteria memiliki `data_type` (number/text/category), `input_type`, `source`
(`application` atau `mahasiswa` untuk auto-fill dari data mahasiswa),
`is_eligibility_filter`, `is_fuzzy_input`, `requires_document`,
`category_options`, `validation_rules`.

### 10.3 Variabel & Membership Function Fuzzy

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/schemes/{id}/variables` | `scheme-list` |
| POST | `/schemes/{id}/variables` | `fuzzy-config` |
| PUT | `/variables/{id}` | `fuzzy-config` |
| DELETE | `/variables/{id}` | `fuzzy-config` |
| POST | `/variables/{id}/membership-functions` | `fuzzy-config` |
| PUT | `/membership-functions/{id}` | `fuzzy-config` |
| DELETE | `/membership-functions/{id}` | `fuzzy-config` |
| GET | `/membership-functions/{id}/chart` | `scheme-list` |

Variabel fuzzy: `role` (`input`/`output`), `data_type`, `domain_min`,
`domain_max`, `normalization`. Membership function `type`:
`linear_up`, `linear_down`, `triangular`, `trapezoidal` (param `parameters`
JSON; output fuzzy wajib bertipe monoton `linear_*` agar inverse Tsukamoto
terdefinisi unik — konfigurasi non-monoton ditolak validasi).
Endpoint `chart` mengembalikan sampel `{x, y}` untuk visualisasi.

### 10.4 Rules Fuzzy

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/schemes/{id}/rules` | `scheme-list` |
| POST | `/schemes/{id}/rules` | `rule-manage` |
| PUT | `/rules/{id}` | `rule-manage` |
| POST | `/rules/{id}/toggle` | `rule-manage` |
| DELETE | `/rules/{id}` | `rule-manage` |
| GET | `/schemes/{id}/rules/validate` | `scheme-list` |

Body rule: `code`, `name`, `operator` (`AND`/`OR`), `priority`,
`output_variable_code` + `output_membership_code`, dan `conditions[]`
(`variable_code`, `membership_code`).

### 10.5 Kuota

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/schemes/{id}/quotas` | `scheme-list` |
| POST | `/schemes/{id}/quotas` | `scheme-edit` |
| PUT | `/quotas/{id}` | `scheme-edit` |
| DELETE | `/quotas/{id}` | `scheme-edit` |

Kuota bertingkat: `scope` (`total`, `fakultas`, `program_studi`, dst.) +
`scope_value` + `quota`.

### 10.6 Portal Mahasiswa (`my/*`)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/my/scholarships` | Skema berstatus `open_registration` yang masih dalam periode `registration_start`–`registration_end` |
| GET | `/my/scholarships/{id}` | Detail skema + form kriteria + status aplikasi mahasiswa |
| POST | `/my/scholarships/{id}/apply` | Buat aplikasi (draft); ditolak 422 bila di luar periode pendaftaran |
| PUT | `/my/applications/{id}/values` | Simpan nilai kriteria `{values: [{criteria_id, value_numeric?, value_text?, value_category?}]}` — hanya menerima `criteria_id` milik skema aplikasi (asing → 422); hanya pada status draft/revision |
| POST | `/my/applications/{id}/submit` | Ajukan (validasi kelengkapan + dokumen wajib); baris nilai dengan semua kolom kosong tidak dianggap terisi → 422 |
| POST | `/my/applications/{id}/documents` | Unggah dokumen (multipart `document_type` `[A-Za-z0-9_-]` maks 60, `file` maks 5MB) |
| GET | `/documents/{id}/download` | Unduh dokumen (pemilik mahasiswa atau staf dengan `application-list`) |

### 10.7 Aplikasi & Verifikasi (staf)

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/applications` | `application-list` (filter `scheme_id`, `status`, pagination) |
| GET | `/applications/{id}` | `application-list` (detail + values + documents) |
| POST | `/applications/{id}/verify` | `verification-verify` `{approved, notes}` |
| POST | `/applications/{id}/reject` | `verification-verify` `{reason}` |
| POST | `/documents/{id}/verify` | `verification-verify` `{status: verified\|rejected\|under_review, rejection_reason?}` |

### 10.8 Simulasi What-If

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/schemes/{id}/simulations` | `simulation-run` |
| POST | `/schemes/{id}/simulations` | `simulation-run` `{quota?, parameters?}` |
| GET | `/simulations/{id}` | `simulation-run` (detail + peringkat hasil) |
| POST | `/simulations/compare` | `simulation-run` `{simulation_ids: []}` |

Simulasi tidak mengubah data produksi; hasil tersimpan terpisah
(`fuzzy_simulations` + `fuzzy_simulation_results`).

### 10.9 Asesmen, Peringkat & Keputusan

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/schemes/{id}/assessments` | `assessment-list` |
| POST | `/schemes/{id}/assessments` | `assessment-run` `{version_id?}` — jalankan inferensi penuh; `version_id` eksplisit wajib berstatus `approved`/`locked` (draft → 422); tanpa `version_id` memakai versi locked/approved terbaru |
| GET | `/assessments/{id}` | `assessment-list` (rankings, results, quota allocations) |
| GET | `/assessments/{id}/explainability/{applicationId}` | `assessment-list` (membership, api rule, defuzzifikasi) |
| POST | `/assessments/{id}/review` | `committee-review` `{recommendation, notes}` |
| POST | `/assessments/{id}/decisions` | `committee-decide` `{application_id, final_status, reason?, notes?}` |
| POST | `/assessments/{id}/finalize` | `committee-decide` `{reason?}` |

Status seleksi per aplikasi: `recommended`, `reserve`, `not_recommended`,
`no_applicable_rule`. Asesmen menyimpan `configuration_snapshot` dan
`input_snapshot` sehingga hasil dapat diaudit ulang.

Aturan integritas hasil:

- **Kuota**: alokasi total + scope (fakultas/prodi). Kandidat yang tidak muat
  scope diturunkan ke `reserve`; kandidat `reserve` dipromosikan kembali
  (pass kedua) selama slot total & scope masih tersedia. Keputusan komite
  mensinkronkan `scholarship_quota_allocations` (termasuk `scope_detail`).
- **Komite**: override ke status berbeda dari sistem wajib `reason`. Review &
  keputusan hanya pada assessment `completed`; setelah `finalized` terkunci.
- **Finalisasi**: ditolak 422 selama masih ada kandidat berperingkat yang
  belum diputuskan komite.

### 10.10 Audit Log

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/audit-logs` | `audit-view` (filter `entity_type`, `entity_id`, `action`, `user_id`, tanggal) |

Seluruh mutasi konfigurasi, aplikasi, verifikasi, simulasi, asesmen, dan
keputusan komite dicatat ke `audit_logs` (before/after JSON, IP, user).

### 10.11 Hasil Beasiswa (Beasiswa Saya)

| Method | Endpoint | Aturan akses |
|---|---|---|
| GET | `/scholarship-results` | Login. Mahasiswa: hanya data miliknya; staf: wajib `application-list` |

Endpoint ini menjadi sumber data halaman **Beasiswa Saya** untuk semua role.
Tidak memakai middleware `permission:` karena perilakunya berbeda per tipe
pengguna; otorisasi ditegakkan di controller:

- **Mahasiswa** (pengguna dengan `users.mahasiswa_id`): query selalu dibatasi
  `where mahasiswa_id = <milik sendiri>`. Parameter `mahasiswa_id`, `q`,
  `status`, `selection`, dan `scheme_id` dari klien **diabaikan** sehingga tidak
  dapat dipakai membaca data mahasiswa lain (anti-IDOR).
- **Staf** (tanpa `mahasiswa_id`): bila tidak memiliki `application-list`
  dikembalikan `403` dengan envelope `{success: false, message}`. Bila berhak,
  seluruh aplikasi ditampilkan dan filter berikut berlaku.

Filter (hanya untuk staf):

| Parameter | Tipe | Keterangan |
|---|---|---|
| `mahasiswa_id` | integer | Batasi ke satu mahasiswa |
| `scheme_id` | integer | Batasi ke satu skema |
| `q` | string | Cari nama **atau** NIM mahasiswa (`LIKE %q%`) |
| `status` | string | Status aplikasi: `draft`, `submitted`, `verified`, `approved`, `rejected`, `revision` |
| `selection` | string | Status seleksi dari ranking: `recommended`, `reserve`, `not_recommended`, `no_applicable_rule` |
| `page`, `per_page` | integer | Pagination standar |

Respons memakai envelope paginasi (`data`, `meta`, `links`) dengan item dari
`ScholarshipResultResource`:

```json
{
  "data": [
    {
      "id": 11,
      "application_number": "APP-2026-0011",
      "scheme": { "id": 1, "code": "PRESTASI", "name": "Beasiswa Prestasi", "academic_year": "2025/2026", "quota": 5 },
      "mahasiswa": { "id": 1, "nama": "Ahmad Fauzi", "nim": "2210421001", "fakultas": "Teknik", "program_studi": "Informatika", "semester": 5, "ipk": 3.45, "penghasilan_ortu": 3500000 },
      "status": "approved",
      "status_label": "Disetujui",
      "submitted_at": "2026-02-10T08:15:00+07:00",
      "verified_at": "2026-02-11T09:00:00+07:00",
      "score": 83.75,
      "rank": 5,
      "is_tie": false,
      "assessment_status": "completed",
      "selection_status": "recommended",
      "selection_label": "Lolos Seleksi",
      "decision": { "final_status": "recommended", "reason": null, "decided_at": "2026-02-20T10:00:00+07:00" },
      "assessed_at": "2026-02-19T16:30:00+07:00"
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 15, "total": 11 }
}
```

Catatan:

- `score`, `rank`, `selection_status`, `decision` bernilai `null` selama aplikasi
  belum masuk asesmen/peringkat.
- `status_label` dan `selection_label` adalah label bahasa Indonesia dari enum;
  frontend memakai label ini untuk badge.
- Untuk mahasiswa, `meta.total` adalah jumlah aplikasi miliknya; untuk staf,
  `meta.total` adalah jumlah seluruh aplikasi (contoh demo: 11; dengan
  `status=approved` menjadi 8).

## 11. Reset Data Analisis (Admin)

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/analysis/reset-preview` | `analysis-reset` |
| POST | `/analysis/reset` | `analysis-reset` (throttle 3/menit per pengguna+IP) |

### GET `/analysis/reset-preview`

Ringkasan jumlah baris yang akan dihapus, dipakai pada dialog konfirmasi:

```json
{
  "success": true,
  "message": "Pratinjau reset data analisis berhasil diambil.",
  "data": {
    "counts": {
      "committee_decisions": 0,
      "committee_reviews": 0,
      "scholarship_quota_allocations": 24,
      "scholarship_rankings": 24,
      "scholarship_assessment_results": 24,
      "scholarship_assessments": 1,
      "fuzzy_simulation_results": 10,
      "fuzzy_simulations": 1,
      "scholarship_document_verifications": 6,
      "scholarship_documents": 6,
      "scholarship_application_values": 96,
      "scholarship_applications": 24,
      "beasiswa_scores": 120,
      "mahasiswas": 120,
      "linked_student_accounts": 1
    },
    "generated_at": "2026-12-01T03:15:00+00:00"
  }
}
```

### POST `/analysis/reset`

```json
{ "confirmation": "RESET" }
```

`confirmation` wajib berisi `RESET` (huruf kapital); nilai lain → `422`.

Proses berjalan dalam satu transaksi database:

1. Akun portal mahasiswa (`users.mahasiswa_id` terisi) yang seluruh role-nya
   `Mahasiswa` dihapus beserta token dan rolenya.
2. Akun staf yang kebetulan terhubung ke data mahasiswa hanya dilepas tautannya
   (`mahasiswa_id = null`).
3. Tabel data analisis dikosongkan dengan urutan dependen → induk:
   `committee_decisions`, `committee_reviews`, `scholarship_quota_allocations`,
   `scholarship_rankings`, `scholarship_assessment_results`,
   `scholarship_assessments`, `fuzzy_simulation_results`, `fuzzy_simulations`,
   `scholarship_document_verifications`, `scholarship_documents`,
   `scholarship_application_values`, `scholarship_applications`,
   `beasiswa_scores`, `mahasiswas`.
4. Berkas dokumen pada disk `local` dihapus **setelah** transaksi commit.
5. Audit `analysis.reset` dicatat dengan ringkasan before/after.

Yang **tidak** dihapus: `scholarship_schemes`, `scholarship_scheme_versions`,
`scholarship_criteria`, `fuzzy_variables`, `fuzzy_membership_functions`,
`fuzzy_rules`, `fuzzy_rule_conditions`, `scholarship_quotas`, `users` (staf),
`roles`, dan `permissions`.

Respons `200` mengembalikan ringkasan yang sama dengan `counts` ditambah
`student_accounts_deleted` dan `student_accounts_unlinked`. Bila terjadi
gangguan di tengah proses, transaksi di-rollback sehingga tidak ada data yang
terhapus sebagian.
