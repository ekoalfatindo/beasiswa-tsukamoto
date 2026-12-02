# Business Workflow — e-Beasiswa Tsukamoto

Dokumen ini menjelaskan alur kerja aplikasi baru dari login hingga ekspor, termasuk
aktor, validasi, status data, dan penanganan kesalahan. Alur mengacu pada sistem
lama, dengan perbaikan yang sudah dicatat di `system-analysis.md`.

## 1. Aktor

| Aktor | Deskripsi |
|---|---|
| **Admin** | Mengelola seluruh data, konfigurasi DSS, pengguna/role, reset kata sandi, dan reset data analisis |
| **Operator** | Mengelola data mahasiswa, menghitung skor, memverifikasi berkas, dan mengekspor laporan; tanpa manajemen pengguna/role |
| **Verifikator** | Memeriksa kelengkapan dokumen dan memverifikasi/menolak aplikasi beasiswa |
| **Komite** | Menjalankan simulasi, meninjau hasil asesmen, memberi keputusan, dan finalisasi seleksi |
| **Mahasiswa** | Portal mandiri: Dashboard, Skema Beasiswa, Beasiswa Saya, Baca Dulu, dan Ubah Password |

Pembatasan tidak hanya di sidebar: setiap endpoint memakai middleware
`permission:*` (atau scope kepemilikan untuk portal mahasiswa), sehingga
mahasiswa tidak dapat membuka data mahasiswa lain, skor global, pengguna,
audit, maupun konfigurasi DSS. Matriks lengkap ada di
`role-permission-matrix.md`.

Autentikasi memakai email + password. Tidak ada registrasi publik; akun dibuat Admin.

## 2. Alur Login dan Sesi

```text
Buka aplikasi
  ├─ token valid? ── tidak → Halaman Login
  │                        ├─ email/password salah → pesan "Email atau password salah"
  │                        ├─ percobaan > 5/menit → 429 "Terlalu banyak percobaan"
  │                        └─ sukses → simpan token + user/permission → Dashboard
  └─ ya → Dashboard
```

Langkah teknis:

1. `POST /api/v1/auth/login` memvalidasi email/password.
2. Backend membuat Sanctum personal access token (masa berlaku 24 jam) dan
   mengembalikan user beserta role/permission.
3. Frontend menyimpan token di `localStorage` dan mengirim header
   `Authorization: Bearer <token>` pada setiap request.
4. Setiap respons `401` menghapus token, menampilkan toast sesi berakhir, dan
   mengarahkan ke login.
5. Logout memanggil `POST /auth/logout` (token dicabut di server), lalu menghapus
   penyimpanan lokal.
6. Jika akun direset Admin, `must_change_password = true`. Login tetap berhasil,
tetapi middleware `password.changed` menolak semua endpoint selain
`/auth/me`, `/auth/logout`, dan `/auth/change-password` dengan
`403 password_change_required`. Frontend otomatis mengarahkan ke
`/ubah-password`; setelah kata sandi diganti, flag dibersihkan dan akses
normal terbuka kembali.

## 3. Alur Dashboard

### 3.1 Staf

1. Setelah login, frontend memanggil `GET /api/v1/dashboard`.
2. Backend menghitung:
   - total mahasiswa;
   - jumlah IPK > 3,00;
   - jumlah penghasilan orang tua < Rp4.000.000;
   - jumlah mahasiswa yang sudah memiliki skor;
   - rata-rata skor;
   - 5 skor tertinggi;
   - distribusi skor (0–20, 21–40, 41–60, 61–80, 81–100);
   - 5 mahasiswa terbaru;
   - waktu perhitungan terakhir.
3. Card statistik bersifat ringkasan; tautan cepat tersedia menuju daftar mahasiswa
   dan halaman peringkat skor.
4. Jika belum ada data, tampil empty state dengan ajakan menambah mahasiswa.
5. Tidak ada angka hardcoded; seluruh metrik berasal dari database.

### 3.2 Mahasiswa

1. Endpoint yang sama mendeteksi `users.mahasiswa_id` lalu mengembalikan
   `mode: "student"`.
2. Data yang dikirim hanya milik pengguna: identitas mahasiswa + skor, daftar
   aplikasi beserta skor/peringkat/status seleksi/keputusan, dan jumlah skema
   yang sedang membuka pendaftaran.
3. Statistik global (`stats`, `top_scores`, `recent_mahasiswa`) tidak dikirim
   sama sekali sehingga data mahasiswa lain tidak bocor.

## 4. Alur Data Mahasiswa

### 4.1 Daftar

- Pagination server-side (default 10 baris).
- Pencarian `q` pada nama, NIM, dan perguruan tinggi (debounce 350 ms).
- Sorting: nama, IPK, penghasilan, tanggal dibuat (asc/desc).
- Filter cepat: IPK minimum dan penghasilan maksimum.
- Tombol aksi mengikuti permission pengguna.
- Keadaan yang ditangani: loading (skeleton), kosong, error + tombol coba lagi.

### 4.2 Tambah

1. Pengguna membuka form (permission `mahasiswa-create`).
2. Field: nama, perguruan tinggi, NIM, alamat, telepon, IPK, penghasilan orang tua.
3. Validasi backend:

| Field | Aturan | Pesan contoh (Indonesia) |
|---|---|---|
| `nama` | wajib, string, maks 80 | "Nama mahasiswa wajib diisi." |
| `nama_pt` | wajib, string, maks 120 | "Nama perguruan tinggi wajib diisi." |
| `nim` | wajib, maks 30, unik | "NIM sudah terdaftar." |
| `alamat` | wajib, maks 255 | "Alamat wajib diisi." |
| `telp` | wajib, maks 25, pola angka/+/-/spasi | "Nomor telepon tidak valid." |
| `ipk` | wajib, numerik, 0–4, 2 desimal | "IPK harus antara 0 dan 4." |
| `penghasilan_ortu` | wajib, integer, ≥ 0 | "Penghasilan orang tua wajib diisi." |

4. Backend menyimpan mahasiswa dan **langsung menghitung skor** dalam satu
   transaksi.
5. Respons sukses → toast "Data mahasiswa berhasil disimpan", daftar diperbarui.
6. Validasi gagal → 422, pesan per field ditampilkan di bawah input.

### 4.3 Ubah

1. Form terisi data terkini (permission `mahasiswa-edit`).
2. Validasi sama, `nim` unik dengan pengecualian ID sendiri.
3. Setelah update, skor dihitung ulang otomatis.
4. Toast "Data mahasiswa berhasil diperbarui".

### 4.4 Hapus

1. Hanya Admin (`mahasiswa-delete`).
2. Konfirmasi SweetAlert2 menyebut nama mahasiswa dan bahwa skor ikut terhapus.
3. Backend menghapus mahasiswa; FK cascade menghapus skor.
4. Setelah sukses, daftar **kembali ke halaman 1 tanpa filter/pencarian** dan
   menampilkan seluruh data terbaru, dengan toast konfirmasi.

### 4.5 Detail

- Modal menampilkan seluruh field, skor terkini, dan waktu perhitungan.
- Rincian membership fuzzy dan kontribusi 12 aturan tersedia di modal **Rincian**
  pada halaman Perhitungan Beasiswa.

## 5. Alur Perhitungan Skor

### 5.1 Rumus

Untuk setiap mahasiswa:

1. Normalisasi penghasilan: `x = penghasilan_ortu / 1.000.000` (juta rupiah).
2. Fuzzyfikasi IPK:
   - rendah: turun linear 1,8 → 2,0 (1 di ≤1,8; 0 di ≥2,0)
   - sedang: trapesium 1,8–2,0–2,5–2,7
   - tinggi: trapesium 2,5–2,7–3,0–3,2
   - istimewa: naik linear 3,0 → 3,2 (0 di ≤3,0; 1 di ≥3,2)
3. Fuzzyfikasi penghasilan:
   - rendah: turun linear 2,5 → 3,0 (juta)
   - sedang: trapesium 2,5–3,0–4,5–5,0
   - tinggi: naik linear 4,5 → 5,0 (juta)
4. Terapkan 12 aturan output konstan (20/15/10, 50/40/30, 75/65/55, 95/85/75).
5. `alpha = min(membership_ipk, membership_penghasilan)`.
6. `score = Σ(alpha × output) / Σ alpha`, dibulatkan 2 desimal (0 jika Σ alpha = 0,
   tetapi partisi membership selalu menutup domain).
7. Simpan skor + `detail` + `calculated_at`.

Contoh: IPK 2,30 (sedang=1) dan penghasilan Rp4.500.000 (sedang=1) →
aturan (sedang, sedang) output 40 → skor **40,00**. Sistem lama menampilkan 21,00
karena cacat unit/formula (lihat `system-analysis.md`).

### 5.2 Pemicu

| Pemicu | Perilaku |
|---|---|
| Tambah mahasiswa | Skor dihitung langsung |
| Ubah IPK/penghasilan | Skor dihitung ulang |
| Ubah field lain | Skor dihitung ulang (idempotent, murah) |
| Tombol **Hitung Ulang** | Hitung ulang seluruh mahasiswa per chunk dalam transaksi |
| Hapus mahasiswa | Skor terhapus via cascade |

Tidak ada status approval. Status perhitungan bersifat turunan:

- **Belum dihitung** — tidak ada baris di `beasiswa_scores`.
- **Sudah dihitung** — baris ada, `calculated_at` terisi.

### 5.3 Daftar Peringkat

- Diurutkan skor menurun (default), dengan nomor peringkat.
- Pencarian nama/NIM/PT dan pagination server-side.
- Filter kategori IPK/penghasilan (opsional dari dashboard).
- Tombol **Hitung Ulang** menggunakan konfirmasi karena memproses semua data.
- Aksi **Rincian** membuka modal berisi membership dan kontribusi setiap aturan.

## 6. Alur Laporan/Ekspor

1. Pengguna dengan permission `report-export` memilih **Export Excel** pada daftar
   mahasiswa atau perhitungan.
2. Frontend meminta endpoint export dengan filter aktif dan menerima blob XLSX.
3. Nama file: `data-mahasiswa-YYYYMMDD-HHMMSS.xlsx` dan
   `skor-beasiswa-YYYYMMDD-HHMMSS.xlsx`.
4. Isi file mengikuti filter/pencarian yang sedang aktif.
5. Tidak ada data sensitif (password/token) di ekspor.

Kolom ekspor mahasiswa: Nama Mahasiswa, Perguruan Tinggi, NIM, IPK, Alamat,
Telepon, Penghasilan Orang Tua.

Kolom ekspor skor: kolom mahasiswa + Skor, Peringkat, Waktu Hitung.

## 7. Alur Manajemen Pengguna (Admin)

1. Daftar pengguna dengan search dan pagination.
2. Tambah: nama, email unik, password minimal 8 karakter, role (boleh lebih dari
   satu).
3. Ubah: password opsional; role dapat diubah.
4. Hapus: konfirmasi; **tidak boleh menghapus akun sendiri** dan tidak boleh
   menghapus Admin terakhir.
5. Perubahan role langsung memengaruhi permission pada login berikutnya; frontend
   memuat ulang profil setelah perubahan role akun sendiri.

### 7.1 Reset kata sandi oleh Admin

1. Admin membuka **Reset Password Pengguna** (`/reset-password-admin`).
2. **Reset satu akun**: pilih aksi **Default** pada baris pengguna, lalu ketik
   ulang email akun sebagai konfirmasi.
3. **Reset massal**: tombol **Reset semua ke default** meminta konfirmasi literal
   `RESET` karena dampaknya ke seluruh akun.
4. Backend menyimpan kata sandi default `Password123` sebagai hash, menetapkan
   `must_change_password = true`, mencabut sesi akun target (kecuali reset akun
   sendiri), dan mencatat audit `user.password_reset_default` /
   `user.password_reset_default_bulk`.
5. Akun pelaku tidak ikut direset pada aksi massal agar Admin tidak terkunci.
   Kata sandi default tidak pernah dikembalikan di respons maupun log.

## 8. Alur Manajemen Role (Admin)

1. Daftar role beserta jumlah pengguna dan permission.
2. Tambah/ubah role: nama unik + centang permission per modul.
3. Hapus role ditolak jika masih dipakai pengguna.
4. Role **Admin** tidak boleh dihapus dan wajib mempertahankan seluruh permission.

## 9. Penanganan Kesalahan

| Kondisi | HTTP | Perilaku UI |
|---|---|---|
| Validasi gagal | 422 | Pesan per field + ringkasan |
| Belum login/token kedaluwarsa | 401 | Hapus sesi, arahkan ke login |
| Tidak punya akses | 403 | Halaman/ toast "Anda tidak memiliki akses" |
| Data tidak ditemukan | 404 | Empty state / toast |
| Terlalu banyak percobaan login | 429 | Pesan tunggu beberapa saat |
| Kesalahan server | 500 | Pesan umum tanpa detail internal + tombol coba lagi |

## 10. Edge Case yang Diuji

- Penghasilan 0 dan IPK 0/4,00 (batas membership).
- NIM duplikat saat tambah dan saat ubah.
- IPK di luar 0–4 dan input non-numerik.
- Pencarian tanpa hasil, halaman melebihi total, sorting dua arah.
- Operator mencoba hapus/user management → 403.
- Menghapus mahasiswa yang punya skor → skor ikut hilang.
- Hitung ulang saat data kosong → respons sukses dengan jumlah 0.
- Token kedaluwarsa/dicabut → 401 dan redirect login.
- Ekspor dengan filter aktif hanya memuat baris yang sesuai.
- Mahasiswa membuka `/mahasiswas`, `/beasiswa-scores`, `/applications`, `/users`,
  `/audit-logs` → 403; membuka `/schemes`, `/my/scholarships`,
  `/scholarship-results` → 200.
- Mahasiswa mengirim `mahasiswa_id` milik orang lain ke `/scholarship-results`
  → tetap hanya data sendiri.
- Akun dengan `must_change_password` membuka `/dashboard` → 403
  `password_change_required`; setelah ganti kata sandi → 200.
- Reset massal tanpa konfirmasi `RESET` → 422; akun pelaku tidak ikut direset.
## 11. Alur Bisnis Modul DSS (Seleksi Beasiswa)

### 11.1 Konfigurasi oleh Admin

1. Buat **skema beasiswa** (kode unik, tahun akademik, periode pendaftaran,
   kuota, aturan eligibilitas). Status awal `draft`.
2. Transisi status mengikuti state machine `SchemeService::TRANSITIONS`:
   `draft` → `configuration` → `ready_for_simulation` → `simulation` →
   `approved` → `open_registration` → `registration_closed` →
   `administrative_verification` → `assessment` → `ranking` →
   `committee_review` → `finalized` → `published`. Transisi yang tidak valid
   ditolak (422).
3. Definisikan **kriteria** (sumber `application` diisi mahasiswa, atau
   `mahasiswa` auto-ambil dari profil; flag eligibility filter, fuzzy input,
   dokumen wajib).
4. Definisikan **variabel fuzzy** (input/output, domain, normalisasi) dan
   **membership function**-nya (`linear_up`/`linear_down`/`triangular`/
   `trapezoidal`; output fuzzy wajib monoton `linear_*`).
5. Susun **rules** (AND/OR, prioritas, output fuzzy set) lalu validasi
   konfigurasi (`GET /schemes/{id}/validate`).
6. Buat **versi konfigurasi** → **approve** (checksum tercatat) → **lock**
   (immutable). Asesmen hanya boleh berjalan pada versi approved/locked —
   `version_id` eksplisit yang menunjuk versi draft ditolak (422).
7. Atur **kuota bertingkat** (total, fakultas, program studi, dst.).

### 11.2 Pendaftaran oleh Mahasiswa

1. Mahasiswa (role Mahasiswa + `users.mahasiswa_id`) membuka portal
   `/beasiswa-saya`, melihat skema `open_registration` yang masih dalam periode
   `registration_start`–`registration_end` — apply di luar jendela ditolak (422).
2. Klik daftar → aplikasi `draft` dibuat; mengisi nilai kriteria dan mengunggah
   dokumen bila `requires_document`. `criteria_id` wajib milik skema aplikasi
   (kriteria skema lain ditolak 422).
3. Submit → status `submitted`/`under_verification`; validasi server menolak
   submit bila kriteria wajib belum lengkap (baris nilai dengan semua kolom
   kosong tidak dianggap terisi) atau dokumen wajib belum ada.
4. Staf (**Verifikator/Operator**) memverifikasi aplikasi dan từng dokumen:
   `verify` / `reject` / `under_review` dengan catatan.

### 11.3 Simulasi (what-if)

- `POST /schemes/{id}/simulations` menjalankan inferensi penuh terhadap
  kandidat `submitted/approved` tanpa mengubah data produksi; hasil tersimpan
  di `fuzzy_simulations`/`fuzzy_simulation_results` dan dapat dibandingkan
  lewat `POST /simulations/compare` (mis. skenario kuota atau parameter MF
  berbeda).

### 11.4 Asesmen Resmi & Keputusan

1. **Asesmen** (`POST /schemes/{id}/assessments`) menjalankan pipeline:
   resolve input → fuzzifikasi → evaluasi rules → inferensi Tsukamoto →
   ranking → klasifikasi status seleksi → alokasi kuota. Snapshot konfigurasi
   dan input disimpan; status `running`→`completed`/`failed`.
   Alokasi kuota dilakukan dua pass: kandidat `recommended` yang tidak muat
   scope diturunkan ke `reserve`, lalu kandidat `reserve` dipromosikan selama
   slot total & scope masih tersedia. Setiap alokasi mencatat `scope_detail`.
2. Setiap hasil dapat dijelaskan lewat
   `GET /assessments/{id}/explainability/{applicationId}` (derajat
   keanggotaan, rule yang fired, kontribusi, skor akhir).
3. **Komite** memberi review (`committee-review`) dan keputusan per aplikasi
   (`committee-decide`: `recommended`/`reserve`/`not_recommended` + alasan);
   keputusan mencatat before/after rank & score dan **mensinkronkan
   `quota_allocations`** agar tidak bertentangan dengan status final.
   Review/keputusan hanya pada assessment `completed`.
4. **Finalisasi** (`committee-decide`) mengunci hasil — ditolak selama masih
   ada kandidat berperingkat yang belum diputuskan komite; setelah finalized,
   keputusan tidak dapat diubah. Status skema dapat ditransisikan ke
   `published`. Seluruh mutasi tercatat di `audit_logs`.

### 11.5 Halaman Beasiswa Saya

1. `GET /scholarship-results` dipakai oleh halaman `/beasiswa-saya`.
2. **Mahasiswa**: backend memaksa filter `mahasiswa_id = users.mahasiswa_id`;
   parameter `mahasiswa_id` dari klien diabaikan sehingga tidak ada IDOR.
3. **Staf** (punya `application-list`): melihat seluruh pendaftar dan dapat
   memfilter `mahasiswa_id`, `scheme_id`, `q` (nama/NIM), `status`, dan
   `selection` (`recommended`/`reserve`/`not_recommended`).
4. Pengguna terautentikasi tanpa tautan mahasiswa dan tanpa `application-list`
   ditolak `403` dengan envelope `success: false`.

### 11.6 Data demo & reproduksi hasil

Seeder `DemoApplicationSeeder` membuat 11 aplikasi (8 approved, 2 submitted,
1 draft) dan `DemoAssessmentSeeder` menjalankan asesmen resmi memakai versi
konfigurasi terkunci. Hasil pada konfigurasi demo: **5 penerima**, 1 cadangan,
2 tidak lolos. Seeder bersifat idempotent dan akan melempar error bila hasil
perhitungan tidak sama dengan 5 penerima, sehingga data demo tidak bisa
bertentangan dengan perhitungan. Detail akun & cara menjalankan ulang ada di
`demo-data.md`.
