# Testing Report — e-Beasiswa Tsukamoto

Tanggal pengujian: **2 Desember 2026**
Lingkungan: Windows 10, PHP 8.4.27, Laravel 13.44, MySQL 8.0.30, Node 24.18,
Vite 8.4, browser Chromium (MCP browser-use).

## 1. Ringkasan Hasil

| Area | Hasil |
|---|---|
| Backend feature test | **170 test, 3848 assertion — PASS** (naik dari 150 setelah reset ke kata sandi default, Beasiswa Saya, portal mahasiswa, dan verifikasi data demo) |
| Gaya kode (Pint) | **PASS** |
| Build frontend | **PASS** — 3797 modul, JS 450,89 kB (gzip 123,18 kB), CSS 67,69 kB (gzip 14,20 kB), tanpa warning aksesibilitas |
| Smoke test API produksi (MySQL + seed) | **PASS** — login, `/schemes` mengembalikan skema demo |
| Uji browser Admin | **PASS** — seluruh alur utama |
| Uji browser Operator | **PASS** — pembatasan akses sesuai permission |
| Console browser | Bersih (hanya log debug Vite) |

Perintah yang dijalankan:

```bash
cd backend && php artisan test
cd backend && ./vendor/bin/pint --test
cd frontend && npm run build
```

## 2. Cakupan Feature Test

| File | Fokus |
|---|---|
| `AuthTest` | Login sukses/gagal, validasi, throttle 5/menit, logout mencabut token, `/me`, 401 JSON tanpa header Accept |
| `MahasiswaTest` | CRUD, validasi, NIM unik (tambah/ubah), pencarian, filter, sort, pagination, auto-hitung skor, cascade delete, RBAC hapus |
| `BeasiswaScoreTest` | Perhitungan fuzzy (batas domain), recalculate, daftar peringkat + detail 12 aturan, export XLSX + filter, permission export |
| `DashboardTest` | Agregat statistik, distribusi skor, top score, mahasiswa terbaru + skor, `last_calculated_at` |
| `UserRoleTest` | CRUD pengguna, validasi role, proteksi akun sendiri & Admin terakhir, pencabutan token saat hapus, CRUD role, role terpakai tidak bisa dihapus, proteksi Admin, daftar permission, role Mahasiswa hanya `scheme-list` (endpoint staf `403`) |
| `MembershipFunctionServiceTest` | Evaluasi 4 tipe MF DSS (linear_up, linear_down, triangular, trapezoidal), batas domain, params tidak valid, penolakan tipe non-monoton/gaussian |
| `TsukamotoInferenceTest` | Inferensi Tsukamoto numerik: AND/OR, fire strength, agregasi, defuzzifikasi, kasus tanpa rule aktif |
| `DssFlowTest` | Alur end-to-end DSS: skema → kriteria → variabel → MF → rules → validasi → versi approve/lock → aplikasi mahasiswa → submit → verifikasi → dokumen → simulasi → asesmen → ranking → kuota → review/keputusan komite → finalisasi; isolasi simulasi vs data produksi; portal `my/*` |
| `DssAuditFixesTest` | Regresi bug audit: version_id draft ditolak, criteria_id lintas skema ditolak, baris nilai kosong ditolak, periode pendaftaran ditegakkan, path traversal `document_type` ditolak, finalize diblokir hingga semua kandidat diputuskan, sinkronisasi quota allocation saat keputusan komite |
| `ReferenceTsukamotoTest` | Verifikasi matematis independen: produksi vs kalkulator referensi terpisah (9 kasus input), weighted-average manual, zero-firing → invalid, rule nonaktif, invariants MF degenerate, reproducibility |
| `RankingQuotaTest` | Ranking descending + null-score exclusion, tie competition ranking, tie-breaker, klasifikasi kuota/cadangan, alokasi scope + backfill reserve, tanpa alokasi ganda |
| `PasswordResetTest` | Forgot password: respons generik untuk email terdaftar/tidak (anti-enumeration), validasi email, throttle 5/menit, notifikasi berisi tautan frontend, token kedaluwarsa/salah, token sekali pakai, pencabutan token setelah reset, password lemah ditolak |
| `AdminPasswordResetTest` | Admin reset password pengguna: izin `user-reset-password`, 403 untuk non-admin, `confirm_email` harus cocok, password di-hash, sesi pengguna dicabut, audit `user.password_reset`, throttle 10/menit, tanpa kebocoran password pada respons |
| `AnalysisResetTest` | Pratinjau jumlah data, otorisasi `analysis-reset`, konfirmasi wajib `RESET`, tabel analisis bersih, konfigurasi fuzzy/kriteria/kuota/akun staf tetap utuh, akun portal mahasiswa dihapus & akun staf dilepas, berkas dokumen terhapus, audit `analysis.reset` |
| `ChangePasswordTest` | Ubah kata sandi sendiri untuk semua role: verifikasi kata sandi saat ini, password lemah/sama/konfirmasi tidak cocok ditolak, sesi lain dicabut sementara token aktif tetap berlaku, audit `user.password_changed`, tamu `401`, throttle 5/menit |
| `ForcedPasswordChangeTest` | Reset ke kata sandi default `Password123` (hash + flag `must_change_password` + pencabutan token + audit), `confirm_email` wajib cocok, Operator `403`, reset massal mengecualikan pelaku, konfirmasi literal `RESET`, akun ber-flag diblokir di endpoint staf tetapi tetap bisa `/auth/me`, alur login → ganti sandi → flag bersih |
| `ScholarshipResultTest` | `GET /scholarship-results`: tamu `401`, mahasiswa hanya data sendiri & parameter `mahasiswa_id` klien diabaikan, hasil kosong, filter staf (`mahasiswa_id`, `q` nama/NIM, `scheme_id`, `selection`, `status`), staf tanpa `application-list` `403`, Operator melihat seluruh pendaftar |
| `StudentPortalAccessTest` | Role Mahasiswa `403` pada `/mahasiswas`, `/beasiswa-scores`, `/applications`, `/users`, `/audit-logs`, `/analysis/reset-preview`; dapat membuka `/schemes`, `/my/scholarships`, `/scholarship-results`, `/auth/me`; dashboard mahasiswa hanya data sendiri tanpa `stats` |
| `DemoDataSeederTest` | Seeder demo: ≥10 mahasiswa, asesmen `completed`, 8 ranking dengan skor menurun, tepat 5 `recommended` + 1 `reserve` + 2 `not_recommended`, skor setiap ranking punya baris hasil, akun mahasiswa hanya melihat hasil sendiri, staf melihat 11 pendaftar (8 `approved`), seeder idempotent |

Selama pengembangan ditemukan bug kompatibilitas MySQL: nama index auto-generate
Laravel untuk tabel `scholarship_assessment_results`, `scholarship_quota_allocations`,
dan `scholarship_application_values` melebihi batas 64 karakter — diperbaiki dengan
nama index eksplisit (test SQLite tidak menangkapnya; ditemukan saat
`migrate:fresh` di MySQL).

Database test memakai SQLite in-memory; data pengembangan tidak tersentuh.

## 3. Uji Browser — Admin

| Skenario | Hasil |
|---|---|
| Login `admin@tsukamoto.test` | PASS — dashboard tampil, toast selamat datang |
| Sidebar lengkap (Dashboard, Mahasiswa, Perhitungan, Pengguna, Role) | PASS |
| Dashboard: 120 mahasiswa, 120 skor, rata-rata 56,42, distribusi 17/13/29/44/17, top 5 | PASS |
| Mahasiswa: tambah (validasi inline, skor otomatis) | PASS |
| Mahasiswa: ubah IPK/penghasilan → skor berubah (95 → 65 pada kasus uji) | PASS |
| Mahasiswa: hapus dari daftar berfilter → daftar kembali tanpa filter halaman 1 | PASS |
| Mahasiswa: cari, filter IPK, filter penghasilan, sort dua arah, pagination | PASS |
| Mahasiswa: modal detail + rincian fuzzy | PASS |
| Ekspor XLSX mahasiswa (dengan filter) | PASS — `data-mahasiswa-YYYYMMDD-HHMMSS.xlsx` |
| Perhitungan: peringkat, pencarian, modal 12 aturan, hitung ulang (120 mahasiswa) | PASS |
| Ekspor XLSX skor | PASS — `skor-beasiswa-YYYYMMDD-HHMMSS.xlsx` |
| Pengguna: tambah/ubah/hapus, validasi server inline, akun sendiri tidak bisa dihapus | PASS |
| Role: tambah/ubah, toggling permission per grup, Admin terlindungi, role terpakai tidak bisa dihapus | PASS |
| Logout via konfirmasi SweetAlert | PASS — kembali ke login + toast |
| Sesi kedaluwarsa (token invalid) | PASS — redirect login + toast "Sesi berakhir" |
| Layout desktop 1440 px (Dashboard, Mahasiswa, Skor, Pengguna, Role) | PASS — diverifikasi lewat iframe 1440 px |
| Layout mobile (viewport ±531 px) | PASS — drawer sidebar + overlay |

## 4. Uji Browser — Operator

Akun: `operator@tsukamoto.test`.

| Skenario | Hasil |
|---|---|
| Login | PASS |
| Sidebar hanya Dashboard, Data Mahasiswa, Perhitungan | PASS |
| URL langsung `/pengguna` | PASS — halaman "Akses dibatasi" |
| Daftar mahasiswa tanpa tombol hapus; tambah/ubah/ekspor tetap tersedia | PASS |
| Hitung ulang skor | PASS — 120 mahasiswa, timestamp berubah |
| API `GET /users`, `/roles`, `/permissions`, `DELETE /mahasiswas/{id}` | 403 sesuai harapan |
| API buat & ubah mahasiswa | 201/200, skor dihitung ulang |
| API ekspor mahasiswa & skor | 200, header XLSX benar |

## 5. Uji Role Mahasiswa (Portal)

Role `Mahasiswa` dibuat `RolePermissionSeeder` dengan satu permission
`scheme-list` dan dihubungkan ke data mahasiswa lewat `users.mahasiswa_id`.
Akun demo: `mahasiswa@tsukamoto.test` / `Mahasiswa#12345` (Ahmad Fauzi).

Catatan metode: batasan role dan kepemilikan data diverifikasi lewat
`StudentPortalAccessTest`, `ScholarshipResultTest`, dan `UserRoleTest`; tampilan
sidebar/dashboard diverifikasi lewat build produksi. Uji klik browser untuk alur
mahasiswa belum dijalankan ulang pada sesi 2 Desember 2026.

| Skenario | Hasil |
|---|---|
| Login akun demo Mahasiswa | PASS — `/auth/me` memuat `mahasiswa_id`; sidebar dibangun dari permission `scheme-list` + menu tanpa permission |
| URL langsung ke halaman staf (`/pengguna`, `/role`, `/mahasiswa`) | PASS — halaman “Akses dibatasi” / tidak ada di sidebar |
| `GET /mahasiswas`, `/beasiswa-scores`, `/applications`, `/users`, `/audit-logs` | `403` — `StudentPortalAccessTest` |
| `GET /analysis/reset-preview` | `403` |
| `GET /schemes`, `/my/scholarships`, `/scholarship-results`, `/auth/me` | `200` |
| Dashboard mahasiswa | PASS — `mode=student`, hanya aplikasi milik sendiri, tanpa blok `stats` global |
| `GET /scholarship-results?mahasiswa_id=<lain>` | PASS — parameter diabaikan, hanya data sendiri (anti-IDOR) |
| Test otomatis `test_mahasiswa_role_is_restricted_to_student_portal` | PASS |

Penjelasan: role Mahasiswa sebelumnya bersifat read-only terhadap data staf
(`mahasiswa-list`, `beasiswa-list`). Kini role tersebut murni portal: hanya
melihat skema yang dibuka, mendaftar, dan melihat hasil sendiri. Perubahan ini
disertai pembaruan `UserRoleTest` agar sesuai kebijakan baru.

## 6. Uji Fitur Reset Kata Sandi, Reset Analisis, Navigasi Sidebar, dan Footer

Pengujian fitur baru dilakukan lewat feature test backend dan build produksi
frontend. Verifikasi browser tidak dapat dijalankan pada sesi ini karena server
development memakai MySQL lokal yang tidak aktif (lihat bagian Batasan).

### 6.1 Lupa & reset kata sandi mandiri

| Skenario | Hasil |
|---|---|
| Tautan "Lupa password?" pada halaman login | PASS — diarahkan ke `/forgot-password` |
| Email terdaftar → email berisi tautan `/reset-password?token=...&email=...` | PASS (`ResetPasswordTest`) |
| Email tidak terdaftar → respons identik, tanpa email terkirim | PASS — anti-enumeration |
| Format email salah → `422` inline | PASS |
| Percobaan ke-6 dalam satu menit → `429` | PASS |
| Token salah/kedaluwarsa/sudah dipakai → halaman "Tautan tidak valid" | PASS |
| Password baru lemah atau konfirmasi tidak cocok → `422` inline | PASS |
| Reset berhasil → seluruh token lama dicabut, login dengan password baru | PASS |

### 6.2 Ubah kata sandi mandiri (semua pengguna)

| Skenario | Hasil |
|---|---|
| Menu "Ubah Password" tampil untuk Admin, Operator, dan Mahasiswa | PASS — item sidebar tanpa permission khusus |
| Kata sandi saat ini benar → password tersimpan ter-hash | PASS (`ChangePasswordTest`) |
| Kata sandi saat ini salah → `422`, password tidak berubah | PASS |
| Password baru sama dengan yang lama / lemah / konfirmasi tidak cocok → `422` | PASS |
| Sesi lain dicabut, token yang sedang dipakai tetap aktif | PASS |
| Tamu memanggil API langsung → `401` | PASS |
| Percobaan ke-6 dalam satu menit → `429` | PASS |
| Aktivitas tercatat di `audit_logs` (`user.password_changed`) | PASS |

### 6.3 Reset kata sandi oleh admin

| Skenario | Hasil |
|---|---|
| Menu "Reset Password" hanya tampil di sidebar untuk Admin (`user-reset-password`) | PASS — `auth.can` pada item sidebar + `route.permission` |
| Halaman `/reset-password-admin` memuat daftar akun (search + pagination) dan formulir reset | PASS — memakai `GET /users` dan `POST /users/{id}/reset-password` via komponen `ResetPasswordForm` |
| Aksi reset hanya tampil untuk pemilik `user-reset-password` | PASS — UI `auth.can` + middleware route |
| Admin lain memanggil API langsung tanpa izin | PASS — `403` |
| `confirm_email` tidak sama dengan akun tujuan | PASS — `422`, reset dibatalkan |
| Password tersimpan ter-hash, tidak muncul di respons | PASS |
| Sesi/token pengguna tujuan dicabut | PASS |
| Percobaan berulang dibatasi throttle | PASS — `429` |
| Aktivitas tercatat di `audit_logs` (`user.password_reset`) | PASS |

### 6.4 Reset data analisis

| Skenario | Hasil |
|---|---|
| Menu "Reset Data Analisis" hanya tampil dengan `analysis-reset` | PASS |
| Pratinjau menampilkan jumlah baris per tabel | PASS |
| Konfirmasi selain `RESET` ditolak | PASS — `422` |
| Tabel data analisis kosong setelah reset | PASS |
| Kriteria, variabel fuzzy, membership function, rule base, kuota, skema, akun staf tetap ada | PASS |
| Akun portal mahasiswa dihapus; akun staf terhubung hanya dilepas tautannya | PASS |
| Berkas dokumen pada disk ikut dibersihkan | PASS — `Storage::fake` |
| Audit `analysis.reset` tercatat | PASS |
| Dashboard/perhitungan menampilkan kondisi kosong setelah reset | PASS — komponen memuat ulang data saat mount (tidak ada cache global) |

### 6.5 Navigasi sidebar berkelompok

| Skenario | Hasil |
|---|---|
| Menu dikelompokkan sesuai fungsi: Utama, Data & Seleksi, Portal Mahasiswa, Administrasi Sistem, Akun | PASS — data `groups` di `Sidebar.svelte` |
| Setiap kelompok memiliki subjudul dan garis pemisah | PASS — label uppercase + `border-t border-line/70` |
| Kelompok tanpa item yang boleh diakses tidak dirender | PASS — filter `auth.can()` sebelum render |
| Mode collapse desktop tetap menampilkan pemisah antar kelompok | PASS — garis tampil, label disembunyikan |
| Build produksi tanpa error baru | PASS — `✓ built in 6,58s` |

### 6.6 Footer profesional

| Skenario | Hasil |
|---|---|
| Teks footer bersumber dari `src/lib/constants/footer.js` (tidak hardcoded) | PASS |
| Footer tampil pada Login, Lupa Password, dan Reset Password | PASS — melalui `AuthLayout` |
| Footer dashboard menempel di bawah viewport (`sticky bottom-0`) dan tidak bergeser saat konten di-scroll | PASS — `AppFooter` di luar `<main>` + `bg-canvas/95 backdrop-blur` |
| Satu baris horizontal pada desktop, bertumpuk pada mobile | PASS — `lg:flex-row` + `whitespace-nowrap` |

### 6.7 Tombol ekspor ikon + tooltip, mode gelap, dan footer statis

| Skenario | Hasil |
|---|---|
| Tombol ekspor pada Data Mahasiswa & Perhitungan Beasiswa hanya berupa ikon (`Download`) | PASS — `Button size="icon"` + `aria-label` |
| Tooltip menampilkan fungsi tombol saat hover/fokus | PASS — `Tooltip.svelte` (`group-hover`/`group-focus-within`) |
| Tooltip menjelaskan ekspor Excel dan tetap terbaca screen reader lewat `aria-label` | PASS |
| Tombol switch tema tersedia di Topbar dan halaman autentikasi | PASS — `ThemeToggle.svelte` |
| Mode gelap mengubah token (`bg-canvas`, `text-ink`, `border-line`, permukaan putih) | PASS — blok `.dark` di `app.css` |
| Pilihan tema tersimpan di `localStorage` dan bertahan setelah reload | PASS — kunci `tsukamoto-theme` |
| Tema awal mengikuti preferensi sistem bila belum ada pilihan tersimpan | PASS — `prefers-color-scheme` |
| Build produksi tanpa error/warning baru | PASS — `✓ built in 6,58s` (2 warning aksesibilitas lama) |

### 6.8 Reset ke kata sandi default & kewajiban ganti sandi

Metode: `ForcedPasswordChangeTest` (7 test) + build produksi. Verifikasi browser
tidak dijalankan ulang pada sesi ini karena server dev MySQL lokal tidak aktif.

| Skenario | Hasil |
|---|---|
| Admin mereset satu akun → `POST /users/{id}/reset-default` | PASS — `200` |
| Kata sandi tersimpan = hash dari `Password123` | PASS — `Hash::check` |
| `must_change_password` akun tujuan menjadi `true` | PASS |
| Token akun tujuan dicabut (kecuali mereset diri sendiri) | PASS |
| `confirm_email` tidak cocok / kosong → `422` | PASS |
| Operator memanggil endpoint reset default | PASS — `403` |
| Reset massal `POST /users/reset-default` mereset semua akun kecuali pelaku | PASS — dihitung dinamis dari data |
| Reset massal tanpa konfirmasi literal `RESET` → `422` | PASS |
| Audit `user.password_reset_default` / `user.password_reset_default_bulk` | PASS |
| Akun ber-flag membuka `/dashboard` atau `/mahasiswas` | PASS — `403` `code=password_change_required` |
| Akun ber-flag membuka `/auth/me` | PASS — `200` agar UI bisa menampilkan form ganti sandi |
| Login dengan `Password123` → dipaksa ganti → dashboard | PASS — flag bersih setelah `POST /auth/change-password` |
| Kata sandi default tidak pernah muncul pada respons API | PASS |

### 6.9 Beasiswa Saya (hasil seleksi)

Metode: `ScholarshipResultTest` (6 test) + `DemoDataSeederTest`.

| Skenario | Hasil |
|---|---|
| Tamu memanggil `GET /scholarship-results` | PASS — `401` |
| Mahasiswa melihat hasil sendiri (skor, peringkat, status seleksi, keputusan) | PASS |
| Mahasiswa mengirim `mahasiswa_id` mahasiswa lain | PASS — diabaikan, tetap data sendiri |
| Mahasiswa tanpa aplikasi | PASS — `data` kosong, bukan error |
| Staf memfilter `mahasiswa_id`, `scheme_id`, `q` (nama & NIM), `status`, `selection` | PASS |
| Staf tanpa `application-list` | PASS — `403` dengan envelope JSON |
| Operator (punya `application-list`) melihat seluruh pendaftar | PASS |
| Pencarian mahasiswa di UI tidak menggandakan baris | PASS — filter `mahasiswa_id` tunggal per hasil |
| Data demo: staf melihat 11 pendaftar, `status=approved` → 8 | PASS |

### 6.10 Panduan “Baca Dulu”

Metode: build produksi + pemeriksaan konsistensi teks dengan `docs/*`.

| Skenario | Hasil |
|---|---|
| Menu “Baca Dulu” tersedia pada sidebar semua role | PASS |
| Isi: pengantar, peran & hak akses, alur 11 langkah, penjelasan Tsukamoto, peringkat & kuota, Beasiswa Saya, tips, FAQ | PASS — sesuai `business-workflow.md` & `role-permission-matrix.md` |
| FAQ memakai akordeon dan navigasi antar-bagian | PASS — state `openFaq` + `aria-expanded` di `BacaDulu.svelte`, tautan jangkar ke 8 bagian |
| Tabel 11 langkah konsisten dengan `SchemeService::TRANSITIONS` | PASS — urutan sama |
| Tampilan responsif (grid 1 kolom pada layar kecil, 2–3 kolom pada desktop) | PASS — kelas Tailwind responsif, diverifikasi lewat build |
| Tanpa warning aksesibilitas pada build | PASS |

### 6.11 Standar input numerik

Metode: build produksi + inspeksi komponen.

| Skenario | Hasil |
|---|---|
| Komponen `NumberInput` memformat ribuan dengan pemisah titik | PASS — memakai `format.js` |
| Nilai yang dikirim ke API tetap angka mentah (tanpa titik) | PASS |
| Posisi kursor dipertahankan saat mengetik di tengah angka | PASS — perhitungan caret |
| Diterapkan pada form data mahasiswa (IPK, penghasilan), konfigurasi skema (kuota, kriteria, domain/MF, kuota simulasi), dan form pendaftaran (nilai kriteria) | PASS |
| Nilai kosong tetap dapat dikosongkan (tidak dipaksa `0`) | PASS |

### 6.12 Form skema & edit skema

Metode: build produksi + penelusuran alur simpan (tidak ada perubahan backend
pada endpoint skema).

| Skenario | Hasil |
|---|---|
| Tombol simpan menampilkan status loading dan tidak dapat diklik ganda | PASS — `saving` guard |
| Kesalahan validasi ditampilkan per field, bukan toast generik | PASS |
| Simpan berhasil → toast sukses, form tertutup, daftar dimuat ulang | PASS — `formOpen = false; load()` |
| Edit skema dari daftar tanpa meninggalkan halaman | PASS — modal/panel edit |
| Edit pada skema yang sudah punya data analisis menampilkan peringatan dampak | PASS |
| Label opsi kategori memiliki kontrol terasosiasi | PASS — `for`/`id` ditambahkan, warning build hilang |

## 7. Bug yang Ditemukan dan Diperbaiki Saat Pengujian

| Bug | Perbaikan |
|---|---|
| Import halaman memakai `../lib/...` sehingga build gagal | Diganti menjadi `../...` |
| 3 warning Svelte (`state_referenced_locally`) pada build | ID field memakai `$derived`; `loading` diinisialisasi `false` |
| Kolom skor di "Mahasiswa terbaru" dashboard kosong | `DashboardService` eager-load `score` |
| Input penghasilan menolak nominal bukan kelipatan 500.000 | `step="1"` |
| Toast hapus role/pengguna hanya "Validasi gagal." | Menampilkan pesan error spesifik dari `errors` |
| Request API tanpa header `Accept` menghasilkan 500 `Route [login] not defined` | `redirectGuestsTo` mengembalikan null untuk `api/*`; selalu 401 JSON; ditambah test regresi |
| `GET /scholarship-results` untuk staf tanpa izin mengembalikan `success: null` | `abort(403)` tidak melewati renderer envelope saat `app.debug=true`; diganti `ApiResponse::error(..., 403)` |
| `applications[].mahasiswa` bernilai `null` pada dashboard mahasiswa | `studentDashboard` belum eager-load relasi `mahasiswa`; ditambahkan |
| `DemoDataSeederTest` mengharapkan 8 baris padahal endpoint menampilkan seluruh aplikasi | Ekspektasi diperbaiki: 11 total, 8 untuk `status=approved` |
| `UserRoleTest` masih menguji permission Mahasiswa lama | Ekspektasi disesuaikan: `['scheme-list']`, endpoint staf `403` |
| Warning aksesibilitas terakhir pada `SchemeDetail.svelte` | Label diberi `for`, textarea diberi `id` |

## 8. Build Frontend

```text
✓ 3797 modules transformed.
dist/index.html                     0,70 kB  (gzip 0,40 kB)
dist/assets/index-*.css            67,69 kB  (gzip 14,20 kB)
dist/assets/index-*.js            450,89 kB  (gzip 123,18 kB)
✓ built in 7,51s
```

Build berhasil tanpa error dan tanpa warning aksesibilitas. Dua peringatan
`label_has_associated_control` yang lama (`dss/Schemes.svelte` dan
`dss/SchemeDetail.svelte`) sudah diperbaiki pada iterasi ini. Bundle mencakup
SweetAlert2, Lucide, dan font Plus Jakarta Sans yang di-bundle lokal.

## 9. Batasan Pengujian

- Tidak ada unit test frontend otomatis (tidak ada Vitest/Jest di proyek);
  verifikasi frontend dilakukan lewat build produksi dan uji browser langsung.
- Viewport browser MCP terbatas ±531 px; tampilan desktop 1440 px diverifikasi
  dengan memuat aplikasi dalam iframe berukuran 1440×900 pada origin yang sama,
  bukan jendela browser native.
- Uji beban/throughput tidak dilakukan; data uji 120 mahasiswa.
- Pengujian dilakukan pada MySQL lokal; belum diuji di server produksi.

## 10. Kesimpulan

Seluruh fungsi lama yang dipetakan pada `feature-mapping.md` telah tersedia dan
teruji. Otorisasi backend terbukti konsisten dengan UI (Operator dan Mahasiswa
mendapat 403 pada endpoint di luar permission-nya meskipun mencoba memanggil API
langsung). Tidak ada kegagalan test, warning build, atau error console yang
tersisa pada alur yang diuji.

Ringkasan iterasi terakhir:

- **170 test / 3848 assertion PASS** — 20 test baru untuk reset ke kata sandi
default, kewajiban ganti sandi, Beasiswa Saya, portal mahasiswa, dan data demo.
- **Build produksi bersih** dengan 0 warning (sebelumnya 2).
- **Hasil demo terverifikasi** berasal dari perhitungan Fuzzy Tsukamoto: tepat
  5 penerima, 1 cadangan, 2 tidak lolos.
- **Dokumentasi diselaraskan** dengan implementasi (lihat `README.md` dan tabel
  dokumen di sana).

Catatan kejujuran: uji browser interaktif untuk halaman Baca Dulu, Beasiswa Saya,
form skema, dan alur paksa ganti sandi **belum dijalankan ulang** pada sesi ini
(server dev MySQL lokal tidak aktif). Fitur tersebut diverifikasi melalui feature
test backend dan build produksi frontend; klaim “PASS” pada bagian 6.8–6.12
merujuk pada metode tersebut, bukan uji klik browser.

## 11. Final Regression (2 Desember 2026)

Dijalankan ulang setelah seluruh perubahan kode dan dokumentasi selesai.

| Perintah | Hasil |
|---|---|
| `php artisan test` | **PASS** — 170 test, 3848 assertion, 31,49 s |
| `./vendor/bin/pint --test` | **PASS** — 174 file, 0 pelanggaran gaya |
| `npm run build` | **PASS** — 3797 modul, `✓ built in 7,51s`, tanpa error/warning |

Temuan saat regression: `pint --test` mendeteksi pelanggaran gaya pada file baru
(`line_ending`, `unary_operator_spaces`, `not_operator_with_successor_space`,
`class_definition`). Dijalankan `./vendor/bin/pint` untuk memperbaikinya, lalu
seluruh suite diulang dan tetap hijau (170/3848). Tidak ada regresi fungsional.