# Development Guide — e-Beasiswa Tsukamoto

Panduan kontribusi: struktur kode, konvensi, perintah, dan cara menambah fitur
tanpa melanggar batasan arsitektur.

## 1. Prinsip

- Backend memegang seluruh aturan bisnis dan otorisasi; frontend hanya
  menampilkan/menyembunyikan UI berdasarkan permission.
- Frontend tidak pernah mengakses database langsung; semua lewat `/api/v1`.
- Satu tanggung jawab per lapisan: Controller tipis → Service → Model.
- Semua pesan pengguna berbahasa Indonesia.
- Nominal Rupiah ditampilkan `id-ID` (`Rp4.500.000`).

## 2. Alur Kerja Harian

Terminal 1 (API):

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2 (frontend):

```bash
cd frontend
npm run dev
```

Sebelum commit/penyerahan:

```bash
cd backend
php artisan test            # 170 test, 3848 assertion
./vendor/bin/pint --test    # harus PASS

cd ../frontend
npm run build               # harus tanpa warning
```

## 3. Backend

### Struktur

```text
app/
├── Exports/            # MahasiswaExport, BeasiswaScoreExport (OpenSpout)
├── Http/
│   ├── Controllers/Api/V1/
│   ├── Middleware/     # EnsurePasswordIsChanged (alias password.changed)
│   ├── Requests/<Domain>/    # Store/Update + authorize()
│   └── Resources/
├── Models/             # User, Mahasiswa, BeasiswaScore + model DSS
├── Policies/
├── Services/           # TsukamotoService, MahasiswaService, BeasiswaScoreService,
│   │                   # DashboardService, UserService, RoleService, AnalysisResetService
│   └── ScholarshipDss/ # Scheme, Application, Simulation, Assessment, Ranking,
│                       # QuotaAllocation, Committee, AuditTrail + FuzzyEngine/*
└── Support/ApiResponse.php
```

### Menambah endpoint

Contoh menambah `GET /api/v1/mahasiswas/{id}/riwayat`:

1. Tambahkan method di controller dan panggil `$this->authorize(...)`.
2. Tambahkan permission baru di `RolePermissionSeeder` bila perlu, lalu
   `php artisan db:seed --class=RolePermissionSeeder`.
3. Daftarkan route di `routes/api.php` dengan middleware `permission:*`.
4. Kembalikan data melalui `ApiResponse::success()` atau resource.
5. Tambahkan feature test di `tests/Feature`.

### Konvensi

- Gunakan `declare(strict_types=1);` pada file baru.
- Validasi di Form Request; controller hanya memanggil service.
- Operasi multi-tabel dibungkus `DB::transaction()` di service.
- Gunakan resource untuk membentuk JSON; jangan mengembalikan model mentah.
- Query string whitelist: `sort` hanya kolom yang diizinkan.
- Pagination memakai `ApiController::perPage()` (1–100, default 10).
- Jangan mengubah pesan error standar tanpa memperbarui frontend dan test.
- Gaya kode mengikuti Laravel Pint (preset `laravel`).
- **Otorisasi berbasis kepemilikan**: endpoint portal dan `GET /scholarship-results`
  harus menurunkan `mahasiswa_id` dari `$request->user()->mahasiswa_id`, bukan dari
  input klien. Bila pengguna tidak punya `mahasiswa_id`, wajibkan permission staf
  (`application-list`) dan kembalikan `ApiResponse::error(..., 403)` — jangan
  `abort(403)` agar envelope JSON tetap konsisten saat `APP_DEBUG=true`.
- **Akun wajib ganti sandi**: `must_change_password` hanya boleh dibersihkan oleh
  `AuthController@changePassword`. Tambahkan endpoint baru ke allowlist
  `EnsurePasswordIsChanged::ALLOWED_PATHS` hanya bila benar-benar aman diakses
  sebelum kata sandi diganti.
- **Kata sandi default** hanya boleh berasal dari `UserService::DEFAULT_PASSWORD`;
  jangan menduplikasi string `Password123` di controller/request, dan jangan
  mengembalikannya pada respons.

### Testing

- Test memakai SQLite in-memory (`phpunit.xml`), `RefreshDatabase`, dan
  `RolePermissionSeeder`; tidak menyentuh database pengembangan.
- Helper di `tests/Feature/ApiTestCase.php`: `actingAsAdmin()`,
  `actingAsOperator()`, `actingAsMahasiswa()`-style helper via `userWithPermissions()`,
  `makeMahasiswa()`, `mahasiswaPayload()`, `assertErrorEnvelope()`.
- Untuk pindah guard di tengah test (mis. mahasiswa lalu admin) panggil
  `$this->app['auth']->forgetGuards()` sebelum `actingAs` berikutnya.
- `assertJsonPath` memakai perbandingan ketat (`assertSame`); angka float `95.0`
  diserialisasi menjadi `95`, jadi gunakan `assertEquals` bila tipe tidak pasti.
- Jalankan serial: `php artisan test` (bukan paralel) agar rate limiter dan
  cache array tetap deterministik.
- Setiap bug yang diperbaiki sebaiknya mendapat test regresi.

## 4. Frontend

### Struktur

```text
src/
├── App.svelte              # shell, guard, routing, toast host
├── lib/
│   ├── api/client.js       # fetch, token, 401 handler, ApiError
│   ├── components/layout/  # AppShell, Sidebar, Topbar
│   ├── components/users/   # ResetPasswordForm (form reset admin, dipakai ulang)
│   ├── components/ui/      # komponen presentasional
│   ├── pages/              # satu file per halaman
│   ├── stores/             # auth.svelte.js, toast.svelte.js, theme.svelte.js
│   ├── constants.js        # grup permission, opsi filter/sort
│   ├── router.svelte.js    # History API router
│   ├── routes.js           # metadata route + permission
│   └── utils/format.js     # formatRupiah, formatNumber, formatScore, initials,
│                           # fieldErrors (pemetaan error 422)
└── app.css                 # token tema Tailwind 4 + kelas komponen
```

### Pola Svelte 5

- State lokal memakai runes: `let x = $state(...)`, `$derived`, `$derived.by`.
- Jangan memakai `export let`; gunakan `$props()` dan `$bindable()`.
- Data turunan dari props/state pakai `$derived`, bukan `$:`.
- Snippet untuk markup berulang: `{#snippet ...}` + `{@render ...}`.
- Efek samping (fetch) di `onMount`; hindari fetch di dalam `$effect` tanpa guard.

### Pola halaman

- Setiap halaman menangani 4 keadaan: loading (skeleton), empty, error
  (`ErrorState` + coba lagi), dan sukses.
- Pencarian memakai `setTimeout` 350 ms; setiap perubahan filter memanggil
  `reloadFromFirstPage()`.
- Setelah menghapus data dari daftar berfilter: kosongkan pencarian/filter,
  kembali ke halaman 1, lalu muat ulang.
- Error 422 dipetakan ke field melalui `ApiError.errors`; error lain memakai toast.
- Aksi destruktif memakai SweetAlert2; umpan balik cepat memakai toast.
- Tombol/aksi dibungkus `auth.can('permission')`; halaman dilindungi
  `route.permission` di `App.svelte`.
- Semua angka/tanggal diformat lewat `utils/format.js`.
- **Input numerik wajib memakai `NumberInput`** (`components/ui/NumberInput.svelte`),
  bukan `<input type="number">` polos. Komponen ini menampilkan pemisah ribuan
  `id-ID`, mengirim angka mentah lewat binding, memulihkan posisi kursor, dan
  mendukung `allowDecimal`/`decimals`/`min`/`error`/`hint`. Untuk nilai non-form
  (tabel, ringkasan) pakai `formatNumber`/`formatScore`.
- Halaman dengan mode ganda (mis. `Dashboard.svelte` → `StudentHome.svelte`,
  `StudentScholarships.svelte`) menentukan mode dari `auth.user?.mahasiswa_id`
  atau role, dan tidak mengirim filter staf saat mode mahasiswa.

### Tema dan UI

- Token warna di `app.css` (`@theme`): background `#EAF7F6`, primary `#0F766E`,
  secondary `#5FAEAA`, ink `#1E293B`, muted `#64748B`, border `#DCEAE8`.
- Kelas komponen yang dipakai ulang: `.surface-card`, `.field-input`,
  `.icon-button`, `.chip`, `.table-head`, `.table-cell`.
- Sidebar desktop 280 px; di bawah `lg` menjadi drawer dengan overlay.
- Menu sidebar didefinisikan sebagai `groups` di `Sidebar.svelte` (satu subjudul
  per kelompok: Utama, Data & Seleksi, Portal Mahasiswa, Administrasi Sistem,
  Akun). Subjudul diikuti garis pemisah; kelompok yang seluruh itemnya tidak
  lolos `auth.can()` tidak dirender. Menambah menu berarti menambah item pada
  kelompok yang sesuai, bukan membuat daftar baru.
- Tema gelap memakai class `dark` pada `<html>` (store `theme.svelte.js`, kunci
  `localStorage` `tsukamoto-theme`). Token `@theme` ditimpa di blok `.dark` pada
  `app.css`, jadi komponen tetap memakai `bg-canvas`, `text-ink`, `border-line`,
  dst. tanpa menulis `dark:` di setiap elemen. Untuk permukaan putih yang di-`@apply`
  (`.surface-card`, `.field-input`, `.icon-button`) tersedia override khusus.
- Tombol ikon tanpa teks wajib memakai `aria-label` dan dibungkus `Tooltip`
  (`components/ui/Tooltip.svelte`) agar fungsi tetap jelas saat hover/fokus.
  `Button` mendukung `size="icon"` untuk aksi ikon 40×40 px.
- Footer dashboard memakai `sticky bottom-0` + `bg-canvas/95 backdrop-blur` di
  `AppFooter.svelte`, sehingga tetap menempel di bawah viewport saat scroll.
- Hindari menambah library chart/UI berat; grafik distribusi memakai SVG/CSS.

## 5. Menambah Permission Baru

1. Tambahkan nama permission di `RolePermissionSeeder` (dan role yang memakainya).
2. **Instalasi yang sudah berjalan**: seeder idempotent tidak menambahkan
   permission baru ke role lama. Tambahkan data migration (lihat
   `2026_12_01_000000_add_account_and_analysis_reset_permissions.php`) yang
   membuat permission dan menyinkronkannya ke Admin.
3. Tambahkan labelnya di `frontend/src/lib/constants.js` pada grup yang sesuai.
4. Lindungi route backend dengan middleware `permission:nama-permission` dan
   policy bila menyangkut resource.
5. Tambahkan `permission` pada metadata route frontend (`routes.js`) atau
   pembungkus tombol `auth.can(...)`.
6. Seed ulang; permission di-cache Spatie, jadi panggil
   `php artisan permission:cache-reset` bila perlu.
7. Perbarui `docs/role-permission-matrix.md`, `docs/api-documentation.md`, dan test
   RBAC (`AuthTest`, `UserRoleTest`).

## 6. Debugging

| Alat | Kegunaan |
|---|---|
| `backend/storage/logs/laravel.log` | Error backend |
| DevTools Network | Melihat status, envelope, header ekspor |
| `php artisan route:list --path=api/v1` | Daftar endpoint aktual |
| `php artisan tinker` | Cek data/relasi cepat |
| `localStorage['tsukamoto.token']` | Token aktif di browser |

Catatan: saat Vite HMR aktif dan file diedit, elemen form bisa terlepas dari DOM.
Muat ulang halaman sebelum melanjutkan uji manual.