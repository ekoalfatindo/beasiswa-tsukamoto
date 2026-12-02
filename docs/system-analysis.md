# Analisis Sistem — e-Beasiswa Tsukamoto

Dokumen ini merangkum hasil pembacaan menyeluruh terhadap source code lama di
`D:\project\Program_for_sell\laravel11\tsukamoto\sc` (Laravel 11, Blade + AdminLTE)
dan dump database `db/prosell_tsukamoto_beasiswa.sql`. Proyek lama hanya dibaca dan
tidak diubah.

## 1. Gambaran Umum

Aplikasi lama adalah aplikasi administrasi internal untuk mengelola data mahasiswa
calon penerima beasiswa dan menghitung skor kelayakan beasiswa menggunakan metode
**Fuzzy Tsukamoto** berdasarkan dua variabel: **IPK** dan **penghasilan orang tua**.

Karakter sistem lama:

- Aplikasi server-rendered (Blade) dengan template AdminLTE 4.
- Satu aktor fungsional: **Admin**.
- Modul inti: autentikasi, dashboard statistik, CRUD mahasiswa, perhitungan skor,
  ekspor Excel.
- Tidak ada alur pendaftaran beasiswa, program beasiswa, pembayaran, approval, atau
  penetapan penerima. Skor hanya berupa peringkat hasil perhitungan.

## 2. Struktur Project Lama

| Area | Isi |
|---|---|
| Framework | Laravel 11.31, PHP ^8.2 |
| Package | `spatie/laravel-permission` 6.15, `maatwebsite/excel` 3.1, `laravel/ui` 4.6 |
| Frontend | Blade, AdminLTE, Bootstrap 5, jQuery, DataTables, SweetAlert2 |
| Route | `routes/web.php` (hanya web; tidak ada API) |
| Controller | `Auth/*`, `DashboardController`, `MahasiswaController`, `TsukamotoController`, `UserController` |
| Service | `TsukamotoService` (fuzzy) |
| Export | `MahasiswaExport`, `BeasiswaExport` |
| Model | `User`, `Mahasiswa`, `Beasiswa` |
| Tabel domain | `users`, `roles`/`permissions` (Spatie), `mahasiswas`, `beasiswas`, `siswas`, `products` |
| Test | Hanya contoh bawaan Laravel (`ExampleTest`) |

Catatan penting: `UserController` ada tetapi **tidak didaftarkan di route dan
view-nya (`users.*`) tidak ada**, sehingga modul manajemen pengguna lama tidak
fungsional. `Siswa` dan `Product` juga tidak memiliki model/controller/route aktif.

## 3. Modul dan Fitur Lama

| # | Modul | Fitur | Aktor | Status lama |
|---|---|---|---|---|
| 1 | Autentikasi | Login, logout, register, lupa password (bawaan Laravel UI) | Publik/Admin | Login berjalan; register terbuka; reset password tanpa konfigurasi mail |
| 2 | Dashboard | Jumlah mahasiswa, jumlah IPK > 3, jumlah penghasilan < 4 juta, card "Others" | Admin | Berjalan; 1 card hardcoded |
| 3 | Data Mahasiswa | List, tambah, edit, hapus, modal detail, export Excel | Admin | Berjalan; validasi minim |
| 4 | Perhitungan Beasiswa | Hitung ulang semua skor, list skor urut menurun, export Excel | Admin | Berjalan; ada bug unit & duplikasi |
| 5 | Manajemen Pengguna | CRUD user + assign role | Admin | Kode ada, route/view tidak ada |
| 6 | Manajemen Role/Permission | Role & permission Spatie | Admin | Hanya via seeder; tidak ada UI |

## 4. Role, Permission, dan Hak Akses Lama

- Role tersedia: **Admin** saja (role id 1, guard `web`).
- Permission tersedia (12): `role-list/create/edit/delete`,
  `product-list/create/edit/delete`, `mahasiswa-list/create/edit/delete`.
- Admin memiliki seluruh permission di atas (pivot `role_has_permissions`).
- Yang benar-benar dicek di controller hanya permission `mahasiswa-*`
  (`MahasiswaController` dan `DashboardController`). Route `/hitung` hanya
  memakai middleware `auth` tanpa permission.
- `DashboardController` memakai middleware permission milik CRUD mahasiswa,
  lalu mendaftarkan `create/store/edit/update/destroy` yang tidak ada di controller
  tersebut — tidak berbahaya, tetapi menandakan copy-paste.
- Registrasi publik aktif (`Auth::routes()`), sehingga siapa pun dapat membuat akun
  tanpa role dan tetap bisa login (menu terbatas karena permission).

## 5. Business Logic Utama

### 5.1 Data Mahasiswa

Field yang disimpan: `nama`, `nama_pt`, `nim`, `alamat`, `telp`, `ipk`,
`penghasilan_ortu`. Validasi lama hanya `required` untuk semua field; tidak ada
batas panjang, rentang IPK, format telepon, atau keunikan NIM. NIM lama tidak unik.
List lama mengambil semua baris (`orderBy('nama')`) lalu dipaginasi di sisi klien
oleh DataTables.

### 5.2 Perhitungan Fuzzy Tsukamoto

`app/Services/TsukamotoService.php`:

- Membership IPK: rendah (linear 0–1,8–2), sedang (trapesium 1,8–2–2,5–2,7),
  tinggi (trapesium 2,5–2,7–3–3,2), istimewa (linear 3–3,2–4).
- Membership penghasilan: rendah (linear 0–2,5–3), sedang (trapesium 2,5–3–4,5–5),
  tinggi (linear 4,5–5–8).
- 12 aturan (IPK × penghasilan) dengan output: 20/15/10, 50/40/30, 75/65/55,
  95/85/75.
- Derajat aturan = `min(membership_ipk, membership_penghasilan)`.
- Skor akhir = rata-rata berbobot output terhadap derajat aturan.
- Skor disimpan di `beasiswas.score_beasiswa` dan diurutkan menurun.

**Cacat implementasi yang ditemukan:**

1. **Unit penghasilan tidak dinormalisasi.** Data disimpan dalam rupiah
   (500.000–6.000.000), tetapi fungsi membership dirancang untuk satuan juta
   (0–8). Akibatnya hampir semua penghasilan dianggap "tinggi". Skor lama pada
   praktiknya = `output aturan × 0,7` (contoh IPK sedang + penghasilan tinggi
   menghasilkan 21).
2. **Rumus bobot tidak sesuai komentar.** Komentar menyebut 70% IPK + 30%
   penghasilan, tetapi rumus `output*0.7 + output*0.3*(1-membership_penghasilan)`
   hanya memakai membership penghasilan dan tidak memakai bobot IPK.
3. **Fungsi linear `reverse` tidak monoton.** Untuk `x` di antara `b` dan `c` nilai
   turun, lalu melompat ke 1 saat `x >= c`, sehingga membership "istimewa"/"tinggi"
   tidak konsisten.
4. **Variasi palsu.** Skor ditambah `(fmod(ipk,0.01)+fmod(penghasilan,0.01))*0.01`
   agar nilai tidak identik. Ini membuat hasil tidak murni dan sulit diuji.
5. **Duplikasi baris skor.** `Beasiswa::updateOrCreate` memakai
   `score_beasiswa` sebagai kunci pencarian. Jika skor berubah, baris baru dibuat
   (bukan memperbarui baris lama), sehingga satu mahasiswa bisa punya banyak skor.
6. **Perhitungan hanya saat membuka `/hitung`.** Data mahasiswa yang baru
   ditambah/diubah belum punya skor sampai halaman itu dibuka; data yang dihapus
   meninggalkan skor yatim (FK lama tidak konsisten).
7. **Skor 0–66,5 tetapi dilabeli "%".** Skala tidak 0–100.

### 5.3 Dashboard Lama

- `jml_mhs` = jumlah NIM.
- `ipk_tinggi` = jumlah IPK > 3 (loop PHP).
- `inc_prioritas` = jumlah penghasilan < 4.000.000 (loop PHP).
- Card keempat hardcoded `150` dengan label "Others" — tidak memiliki sumber data.
- Tidak ada grafik, aktivitas terbaru, atau status perhitungan.

### 5.4 Export Lama

- `mahasiswa.xlsx`: nama, PT, NIM, IPK, alamat, telp, penghasilan.
- `score_beasiswa.xlsx`: field mahasiswa + skor, urut skor menurun.
- Heading mengandung typo `PEMGHASILAN ORTU`.
- Export tidak memakai permission khusus (hanya `auth`), dan mengambil seluruh data
  tanpa filter.

## 6. Analisis Database Lama

| Tabel | Fungsi | Catatan |
|---|---|---|
| `users` | Akun login | 1 baris (admin@gmail.com) |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | RBAC Spatie | Role Admin, 12 permission |
| `mahasiswas` | Master mahasiswa | 100 baris demo; NIM tidak unik; tidak ada index selain PK |
| `beasiswas` | Skor per mahasiswa | 100 baris; kolom DB `mahasiswa_id`, migration memakai `mahasiswas_id`; tidak unik per mahasiswa |
| `siswas` | Sisa percobaan | Kosong, tidak dipakai |
| `products` | Scaffold | Kosong, tidak dipakai |
| `cache`, `jobs`, `sessions`, `password_reset_tokens` | Infrastruktur Laravel | Tidak relevan ke domain |

Kelemahan struktur:

- Nama kolom FK tidak konsisten antara migration (`mahasiswas_id`) dan database
  aktual (`mahasiswa_id`).
- Tidak ada constraint unik NIM maupun unik skor per mahasiswa.
- Tipe `double` untuk IPK dan `decimal` tanpa presisi eksplisit.
- Tidak ada index untuk pencarian/sort nama, IPK, penghasilan.
- Tidak ada audit kapan skor dihitung.
- Tidak ada `ON DELETE CASCADE` yang terbukti berjalan pada dump (FK hanya index).

## 7. Analisis UI/UX Lama

- Login: halaman Bootstrap sederhana.
- Layout: sidebar gelap AdminLTE, navbar, footer, konten card.
- Menu: Dashboard, Data Mahasiswa, Perhitungan Beasiswa, Sign Out.
- Data mahasiswa: tabel DataTables (search, sort, paging sisi klien), modal detail,
  tombol tambah/edit/hapus, notifikasi SweetAlert.
- Perhitungan: tabel skor + tombol export.
- Dashboard: 4 small-box; satu hardcoded.
- Tidak ada empty/loading/error state eksplisit, tidak ada filter server-side,
  tidak ada tampilan mobile yang dipikirkan khusus.

## 8. Keputusan Rebuild

Fitur yang **dipertahankan**:

1. Login/logout dan proteksi seluruh halaman.
2. CRUD mahasiswa (list, detail, tambah, edit, hapus).
3. Perhitungan skor fuzzy Tsukamoto untuk seluruh mahasiswa dan peringkat skor.
4. Dashboard statistik (jumlah mahasiswa, IPK > 3, penghasilan < 4 juta) + data
   turunan yang benar-benar tersedia.
5. Export Excel data mahasiswa dan hasil perhitungan.
6. RBAC berbasis permission, kini benar-benar ditegakkan di backend.
7. Manajemen pengguna dan role yang sebelumnya setengah jadi, diselesaikan.

Perbaikan yang **disengaja** (didokumentasikan agar tidak dianggap regresi):

- Penghasilan dinormalisasi ke satuan juta sebelum fuzzyfikasi.
- Membership dibuat monoton dan konsisten; skor memakai rata-rata berbobot
  Tsukamoto standar pada skala 0–100.
- Satu skor per mahasiswa (unique `mahasiswa_id`), dihitung ulang otomatis saat
  data berubah dan tersedia tombol hitung ulang.
- NIM unik, validasi rentang IPK 0–4, validasi panjang field, sanitasi input.
- Skor menyimpan rincian perhitungan (JSON) untuk transparansi/audit.
- Pagination, search, filter, dan sort dilakukan di server.
- Registrasi publik dihapus; akun dibuat oleh Admin.
- Role default: **Admin** (semua akses) dan **Operator** (input/hitung/export tanpa
  hapus dan tanpa manajemen pengguna) untuk menerapkan least privilege.
- Card "Others" hardcoded dihapus; diganti metrik nyata (sudah dihitung, rata-rata
  skor, distribusi skor, aktivitas terbaru).

Fitur yang **tidak dibawa** (tidak pernah ada/aktif di sistem lama):

- `products`, `siswas`.
- Register publik, lupa password via email (tidak terkonfigurasi dan tidak dipakai).
- Alur pendaftaran beasiswa, approval, pembayaran, penetapan penerima — tidak
  ditemukan di source code sehingga tidak dibuat.

## 9. Risiko dan Mitigasi

| Risiko | Mitigasi |
|---|---|
| Perubahan hasil skor dibanding data lama | Didokumentasikan; rincian perhitungan disimpan; skor lama tetap dapat dibandingkan melalui dump referensi |
| Data lama tidak dimigrasikan otomatis | Seeder demo + panduan impor; aplikasi baru memakai database sendiri |
| Token bocor di localStorage | Masa berlaku token dibatasi, logout mencabut token, rate limit login, validasi backend |
| Operasi massal memperlambat | Recalculate memakai chunk + upsert dalam transaksi |
| Penghapusan mahasiswa menghapus skor | Dijelaskan di UI konfirmasi dan cascade FK |