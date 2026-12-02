# Arsitektur Aplikasi Baru

## 1. Stack

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13.44, PHP 8.4, MySQL 8 |
| API | REST `/api/v1`, Sanctum token, Spatie Permission 8 |
| Export | `openspout/openspout` (XLSX streaming) |
| Frontend | Svelte 5 (runes), Vite 8, Tailwind CSS 4 |
| UI | Komponen custom, SweetAlert2, toast, Lucide icons, Plus Jakarta Sans |
| Testing | PHPUnit 170 test / 3848 assertion (feature + unit + verifikasi matematis independen), build produksi, uji browser manual per role |

Frontend dan backend adalah dua aplikasi terpisah (`backend/` dan `frontend/`) yang
berkomunikasi hanya melalui HTTP API. Frontend tidak mengakses database dan tidak
memuat business logic inti.

```text
┌─────────────────────┐        HTTPS/JSON        ┌──────────────────────────┐
│ Svelte 5 SPA        │ ───────────────────────► │ Laravel 13 REST API      │
│ (Vite, Tailwind 4)  │ ◄─────────────────────── │ Sanctum + Spatie + MySQL │
└─────────────────────┘   Bearer token, XLSX      └──────────────────────────┘
```

## 2. Struktur Backend

```text
backend/
├── app/
│   ├── Exports/                 # MahasiswaExport, BeasiswaScoreExport
│   ├── Http/
│   │   ├── Controllers/Api/V1/  # Auth, Dashboard, Mahasiswa, BeasiswaScore, User, Role,
│   │   │                        # Permission + DSS (Scheme, Criterion, FuzzyVariable,
│   │   │                        # FuzzyRule, Quota, Application, Simulation, Assessment,
│   │   │                        # Committee, AuditLog)
│   │   ├── Requests/            # Form Request per aksi
│   │   ├── Resources/           # API Resource
│   │   └── Controllers/Controller.php
│   ├── Models/                  # User, Mahasiswa, BeasiswaScore + 15 model DSS
│   ├── Policies/                # Mahasiswa, BeasiswaScore, User, Role
│   ├── Providers/
│   ├── Services/                # TsukamotoService (lama), MahasiswaService, BeasiswaScoreService,
│   │   │                        # DashboardService, UserService, RoleService
│   │   └── ScholarshipDss/      # Domain services DSS (Scheme, Criteria, FuzzyConfig,
│   │                            # Application, Document, Simulation, Assessment, Ranking,
│   │                            # QuotaAllocation, Committee, AuditTrail,
│   │                            # ConfigurationResolver, InputResolver)
│   │       └── FuzzyEngine/     # MembershipFunction, Fuzzification, RuleEvaluation,
│   │                            # TsukamotoInference, RuleValidation
│   └── Support/ApiResponse.php  # Envelope respons konsisten
├── bootstrap/app.php            # Routing API, middleware alias, exception renderer
├── config/                      # auth, cors, sanctum, permission
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── routes/api.php
└── tests/Feature/
```

### Alur request

```text
Request → Route → Middleware (auth:sanctum, throttle, permission, password.changed)
        → FormRequest (validasi + authorize)
        → Controller (tipis)
        → Policy (otorisasi resource)
        → Service (business logic + DB transaction)
        → Model (query/relasi)
        → Resource + ApiResponse (JSON)
```

Controller tidak berisi perhitungan fuzzy, transaksi, atau query kompleks. Contoh:

- `MahasiswaController@store` memanggil `MahasiswaService::create()` yang menyimpan
  mahasiswa dan menghitung skor dalam satu transaksi.
- `BeasiswaScoreService::recalculateAll()` memakai chunk + upsert.
- `DashboardService::summary()` mengembalikan agregat dalam satu query.
- Modul DSS memisahkan engine murni dari persistensi: `FuzzyEngine/*` tidak
  menyentuh database (input = array konfigurasi), sedangkan `ScholarshipDss/*`
  menangani Eloquent, snapshot versi, transaksi, dan audit trail. Asesmen resmi
  dijalankan `AssessmentService` yang mengomposisikan resolver → engine →
  ranking → kuota dalam satu transaksi dengan snapshot konfigurasi & input.

## 3. Konvensi API

- Base URL: `/api/v1`.
- JSON envelope:

```json
{
  "success": true,
  "message": "Data berhasil diproses",
  "data": {},
  "meta": {"current_page": 1, "last_page": 5, "per_page": 10, "total": 48}
}
```

- Error validasi (`422`):

```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {"nim": ["NIM sudah terdaftar."]}
}
```

- Status: 200 OK, 201 Created, 204/200 Delete, 401, 403, 404, 422, 429, 500.
- Pagination: `page`, `per_page` (maks 100), `meta` di respons.
- Search/sort/filter memakai query string; whitelist kolom sort di backend.
- Semua pesan error untuk pengguna berbahasa Indonesia.

### Daftar endpoint

| Method | Endpoint | Permission |
|---|---|---|
| POST | `/auth/login` | publik (throttle 5/menit) |
| POST | `/auth/logout` | auth |
| GET | `/auth/me` | auth |
| POST | `/auth/change-password` | auth (throttle 5/menit) |
| GET | `/dashboard` | auth — respons berbeda untuk staf vs mahasiswa (`mode: student`) |
| GET | `/scholarship-results` | auth — mahasiswa: data sendiri; staf: `application-list` |
| GET | `/mahasiswas` | `mahasiswa-list` |
| POST | `/mahasiswas` | `mahasiswa-create` |
| GET | `/mahasiswas/{id}` | `mahasiswa-list` |
| PUT | `/mahasiswas/{id}` | `mahasiswa-edit` |
| DELETE | `/mahasiswas/{id}` | `mahasiswa-delete` |
| GET | `/mahasiswas/export` | `report-export` |
| GET | `/beasiswa-scores` | `beasiswa-list` |
| POST | `/beasiswa-scores/recalculate` | `beasiswa-calculate` |
| GET | `/beasiswa-scores/export` | `report-export` |
| GET | `/users` | `user-list` |
| POST | `/users` | `user-create` |
| GET | `/users/{id}` | `user-list` |
| PUT | `/users/{id}` | `user-edit` |
| DELETE | `/users/{id}` | `user-delete` |
| POST | `/users/{id}/reset-default` | `user-reset-password` (kata sandi `Password123`) |
| POST | `/users/reset-default` | `user-reset-password` (massal, konfirmasi `RESET`) |
| GET | `/roles` | `role-list` |
| POST | `/roles` | `role-create` |
| GET | `/roles/{id}` | `role-list` |
| PUT | `/roles/{id}` | `role-edit` |
| DELETE | `/roles/{id}` | `role-delete` |
| GET | `/permissions` | `role-list` |

Endpoint modul DSS (detail payload lihat `api-documentation.md` §10):

| Grup | Endpoint |
|---|---|
| Skema | `/schemes` CRUD, `/schemes/{id}/transition`, `/versions` + approve/lock, `/validate` |
| Konfigurasi | `/schemes/{id}/criteria`, `/variables` (+`/membership-functions`, `/chart`), `/rules` (+`/toggle`, `/validate`), `/quotas` |
| Portal mahasiswa | `/my/scholarships`, `/my/applications/{id}/values|submit|documents`, `/documents/{id}/download` |
| Aplikasi & verifikasi | `/applications`, `/applications/{id}/verify|reject`, `/documents/{id}/verify` |
| Simulasi | `/schemes/{id}/simulations`, `/simulations/{id}`, `/simulations/compare` |
| Asesmen & komite | `/schemes/{id}/assessments`, `/assessments/{id}`, `/explainability/{app}`, `/review`, `/decisions`, `/finalize` |
| Audit | `/audit-logs` (`audit-view`) |
| Reset analisis | `/analysis/reset-preview`, `/analysis/reset` (`analysis-reset`) |

## 4. Autentikasi dan Otorisasi

- **Sanctum personal access token**. Login membuat token (nama `spa`, kedaluwarsa
  24 jam), dikirim sebagai `Authorization: Bearer`.
- Token disimpan di `localStorage`; tidak ada cookie lintas origin sehingga CORS
  tidak memakai credentials.
- **Spatie Permission** guard `web`, 31 permission dan 5 role:
  - **Admin**: seluruh permission, termasuk `user-reset-password` dan `analysis-reset`.
  - **Operator**: data mahasiswa, skor, verifikasi berkas, ekspor (tanpa hapus,
    manajemen pengguna/role, atau reset analisis).
  - **Verifikator**: verifikasi aplikasi & dokumen (`scheme-list`,
    `application-list`, `verification-verify`).
  - **Komite**: simulasi, asesmen (baca), review, keputusan, finalisasi.
  - **Mahasiswa**: hanya `scheme-list`; seluruh akses portal memakai
    `users.mahasiswa_id` dan kepemilikan data.
- Otorisasi dicek berlapis:
  1. middleware `auth:sanctum` pada grup route;
  2. middleware `permission:*` untuk akses modul staf;
  3. Policy per resource untuk aksi spesifik;
  4. scope kepemilikan di controller (`ScholarshipResultController`,
     `DashboardController`, portal `my/*`) — parameter ID dari klien diabaikan;
  5. middleware `password.changed` untuk akun ber-flag `must_change_password`.
- Frontend hanya menyembunyikan menu/tombol berdasarkan permission dari `/auth/me`.
  Security sebenarnya tetap di backend.
- Login di-throttle per kombinasi email+IP. Logout mencabut token aktif.
- Reset kata sandi mandiri (`/auth/change-password`) dan reset oleh admin
  (`/users/{id}/reset-password`) mencabut token sesi lain; reset via email
  (`/auth/reset-password`) mencabut seluruh token pengguna.
- Admin dapat mereset akun ke kata sandi default `Password123`; akun tersebut
  mendapat `must_change_password = true` dan ditolak di semua endpoint selain
  `/auth/me`, `/auth/logout`, `/auth/change-password` sampai kata sandi diganti.
- Tidak ada register publik. Admin terakhir dan akun sendiri tidak dapat dihapus.

## 5. Frontend

```text
frontend/src/
├── App.svelte                  # shell + router + guard + notifikasi
├── app.css                     # Tailwind 4 + tema light teal
├── main.js
└── lib/
    ├── api/client.js           # fetch wrapper, token, 401 handler, error mapping
    ├── components/
    │   ├── dss/                 # MembershipChart (visualisasi MF)
    │   ├── layout/             # AppShell, Sidebar, Topbar
    │   ├── users/              # ResetPasswordForm (dipakai modal Pengguna & halaman admin)
    │   └── ui/                 # Button, Input, NumberInput (format ribuan), Select, Link,
    │                           # Modal, Pagination, PageHeader, StatCard, ScoreBadge,
    │                           # EmptyState, ErrorState, TableSkeleton, ToastHost, Tooltip,
    │                           # ThemeToggle, Brand, BootScreen
    ├── pages/
    │   ├── dss/                # Schemes, SchemeDetail (tab: kriteria, variabel fuzzy,
    │   │                       # rules, kuota, aplikasi, simulasi, asesmen, komite),
    │   │                       # StudentScholarships (Beasiswa Saya), ApplyForm
    │   ├── BacaDulu.svelte     # Panduan pengguna: peran, alur 11 langkah, Tsukamoto,
    │   │                       # peringkat, Beasiswa Saya, tips, FAQ akordeon
    │   ├── StudentHome.svelte  # Dashboard khusus mahasiswa (dipilih oleh Dashboard.svelte)
    │   └── (root)              # Login, ForgotPassword, ResetPassword, ChangePassword,
    │                           # Dashboard, MahasiswaList, MahasiswaForm, Scores, Users,
    │                           # Roles, ResetPasswordAdmin, ResetAnalysis, Forbidden, NotFound
    ├── stores/                 # auth.svelte.js, toast.svelte.js, theme.svelte.js
    ├── constants.js            # grup permission untuk form role
    ├── router.svelte.js        # History API router
    ├── routes.js               # metadata route + permission
    └── utils/format.js         # formatRupiah, formatNumber, formatScore, tanggal,
                                # inisial, fieldErrors (pemetaan error 422)
```

Detail mahasiswa dan rincian fuzzy dirender sebagai modal di dalam halaman daftar,
bukan komponen domain terpisah.

- Router SPA kecil berbasis History API (tanpa dependency tambahan), mendukung
  parameter dinamis dan guard login.
- State global minimal: auth (token/user/permission) dan toast. State halaman
  memakai runes lokal.
- Setiap halaman menangani loading, error, empty, dan success.
- Form memetakan error 422 ke field masing-masing (`fieldErrors`).
- Input numerik memakai `NumberInput` dan `utils/format.js`: tampilan memakai
  pemisah ribuan `id-ID`, sedangkan nilai yang dikirim ke API tetap angka mentah;
  posisi kursor dipulihkan setelah pemformatan.
- Aksi destruktif/important memakai SweetAlert2; feedback cepat memakai toast.
- Semua nominal Rupiah diformat `id-ID` (contoh `Rp4.500.000`).

### Routing halaman

| Path | Halaman | Guard |
|---|---|---|
| `/login` | Login | publik (redirect jika sudah login) |
| `/forgot-password` | Minta tautan reset kata sandi | publik |
| `/reset-password` | Atur ulang kata sandi dari tautan email | publik |
| `/` | Dashboard (staf) / ringkasan mahasiswa (mode `student`) | login |
| `/baca-dulu` | Panduan pengguna & penjelasan metode | login |
| `/ubah-password` | Ubah kata sandi sendiri | login |
| `/mahasiswa` | Daftar mahasiswa | `mahasiswa-list` |
| `/mahasiswa/tambah` | Form tambah | `mahasiswa-create` |
| `/mahasiswa/:id/ubah` | Form ubah | `mahasiswa-edit` |
| `/skor` | Peringkat skor | `beasiswa-list` |
| `/pengguna` | Manajemen pengguna | `user-list` |
| `/role` | Manajemen role | `role-list` |
| `/reset-password-admin` | Reset kata sandi pengguna lain | `user-reset-password` |
| `/reset-analisis` | Reset data analisis (sesi baru) | `analysis-reset` |
| `/beasiswa` | Daftar & kelola skema beasiswa | `scheme-list` |
| `/beasiswa/:id` | Detail skema (kriteria, fuzzy, rules, kuota, aplikasi, simulasi, asesmen, komite) | `scheme-list` |
| `/beasiswa-saya` | Portal mahasiswa (skema tersedia & status aplikasi) | login |
| `/beasiswa-saya/:id` | Formulir pendaftaran beasiswa | login |

Route yang tidak sesuai permission menampilkan halaman **Akses dibatasi** (frontend),
dan endpoint API tetap mengembalikan 403. Route tak dikenal menampilkan 404.

## 6. Desain UI

- Identitas: light teal. Background `#EAF7F6`, surface `#FFFFFF`, primary
  `#0F766E`, secondary `#5FAEAA`, border `#DCEAE8`, teks `#1E293B`/`#64748B`.
- Font Plus Jakarta Sans (di-bundle via `@fontsource-variable`).
- Sidebar putih, item aktif teal lembut dengan indikator; navbar minimal dengan
  breadcrumb/judul dan menu pengguna.
- Menu sidebar dikelompokkan per fungsi dengan subjudul dan garis pemisah:
  **Utama**, **Data & Seleksi**, **Portal Mahasiswa**, **Administrasi Sistem**,
  dan **Akun**. Kelompok tanpa item yang boleh diakses otomatis disembunyikan.
- Aksi ekspor Excel memakai tombol ikon (`Download`) tanpa label teks; fungsi
  dijelaskan lewat tooltip CSS yang muncul saat hover/fokus.
- Mode terang/gelap dapat dipilih dari tombol di Topbar dan halaman autentikasi.
  Preferensi disimpan di `localStorage` (`tsukamoto-theme`) dan diterapkan dengan
  class `dark` pada `<html>`; token warna Tailwind ditimpa di `app.css`.
- Footer dashboard bersifat statis: `sticky bottom-0` sehingga tetap menempel di
  bawah viewport saat konten/slider di-scroll.
- Card `rounded-2xl`, border tipis, shadow lembut; tanpa gradient berlebihan.
- Tabel responsif: header sticky, zebra halus, badge status, aksi ikon + tooltip.
- Mobile: sidebar drawer + overlay, tabel dapat di-scroll horizontal, form satu kolom.
- Grafik distribusi skor memakai SVG sederhana (tanpa library chart berat).

## 7. Keamanan

- Password di-hash (bcrypt/argon default Laravel), minimal 8 karakter.
- Mass assignment dibatasi (fillable/guarded).
- Semua input divalidasi Form Request; query memakai Eloquent binding (anti SQLi).
- Output API berupa resource terstruktur; frontend meng-escape teks Svelte (anti XSS).
- Rate limit login; token kedaluwarsa; logout mencabut token.
- CORS dibatasi ke origin frontend (`FRONTEND_URL`).
- File export dibuat server-side dengan isi terbatas; tidak menerima upload.
- Error produksi tidak menampilkan stack trace (`APP_DEBUG=false`).
- Permission dicek di backend pada setiap endpoint; frontend hanya kosmetik.

## 8. Konfigurasi Environment

Backend (`backend/.env`):

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tsukamoto_beasiswa
DB_USERNAME=root
DB_PASSWORD=
SANCTUM_EXPIRATION=1440
```

Frontend (`frontend/.env`):

```dotenv
VITE_API_URL=http://127.0.0.1:8000/api/v1
```

## 9. Pengujian

- **Backend**: feature test untuk login/logout/me, throttle, RBAC per role, CRUD,
  validasi, pencarian/sort/pagination, perhitungan fuzzy (kasus batas), auto
  recalculate, cascade delete, dashboard, export (header XLSX), proteksi user/role.
- **Frontend**: build produksi tanpa warning (Vite 8), verifikasi langsung di browser
  untuk login → CRUD → hitung → export → manajemen pengguna sebagai Admin dan
  Operator, termasuk URL langsung ke halaman terlarang, sesi kedaluwarsa, dan
  tampilan desktop 1440 px.
- **Regression**: setelah perbaikan bug, jalankan ulang seluruh suite dan alur
  bisnis utama. Hasil audit menyeluruh (feature inventory, verifikasi matematis
  fuzzy dengan kalkulator referensi independen, bug report, security audit,
  regression matrix, final report) terdokumentasi di `docs/audit/`.

## 10. Keputusan Teknis Penting

| Keputusan | Alasan |
|---|---|
| Sanctum token, bukan cookie SPA | Frontend dan backend berjalan di origin berbeda; token sederhana dan mudah diuji |
| Router custom tanpa dependency | Mengurangi risiko kompatibilitas Svelte 5 dan menjaga bundle kecil |
| Skor dihitung otomatis | Menghilangkan data skor basi/duplikat dari sistem lama |
| Fuzzy diperbaiki (unit + membership monoton) | Menghasilkan skor 0–100 yang dapat diaudit; cacat lama didokumentasikan |
| Export memakai OpenSpout | Ringan, streaming, kompatibel PHP 8.4/Laravel 13 |
| Tanpa soft delete | Sesuai perilaku lama; cascade menjaga integritas |
| Admin + Operator + Verifikator + Komite + Mahasiswa | Menerapkan least privilege yang tidak ada di sistem lama; Mahasiswa hanya mengakses portal dan hasil sendiri |