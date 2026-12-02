# Feature Mapping — Lama vs Baru

| Modul Lama | Fitur Lama | Implementasi Baru | Status |
|---|---|---|---|
| Autentikasi | Login email/password | `POST /api/v1/auth/login` + halaman login Svelte | Diimplementasikan |
| Autentikasi | Logout | `POST /auth/logout` (cabut token) + tombol keluar | Diimplementasikan |
| Autentikasi | Register publik | Dihapus; akun dibuat Admin melalui menu Pengguna | Diganti (keamanan) |
| Autentikasi | Lupa password via email | Halaman `/forgot-password` + broker Laravel (token sekali pakai, 60 menit) + `/reset-password` | Diimplementasikan |
| Autentikasi | — | Ubah kata sandi sendiri untuk semua peran (`/ubah-password`) + cabut sesi lain | Baru |
| Autentikasi | — | Reset ke kata sandi default `Password123` (satu akun & massal) + kewajiban ganti sandi (`must_change_password`) | Baru |
| Autentikasi | — | Akun ber-flag hanya boleh mengakses `/auth/me`, `/auth/logout`, `/auth/change-password` (`password.changed`) | Baru |
| Dashboard | Jumlah mahasiswa | Card "Total Mahasiswa" dari `COUNT` | Diimplementasikan |
| Dashboard | IPK > 3 | Card "IPK > 3,00" dari `COUNT` dengan filter | Diimplementasikan |
| Dashboard | Penghasilan < 4 juta | Card "Penghasilan < Rp4 jt" dari `COUNT` | Diimplementasikan |
| Dashboard | Card "Others" hardcoded 150 | Dihapus; diganti metrik nyata (sudah dihitung, rata-rata skor, distribusi, top 5, aktivitas) | Diganti |
| Dashboard | — | Grafik distribusi skor, top 5, mahasiswa terbaru | Baru |
| Dashboard | — | Dashboard adaptif: staf melihat agregat, mahasiswa hanya ringkasan & hasil miliknya (`mode: student`) | Baru |
| Data Mahasiswa | List semua data (client-side DataTables) | List server-side + pagination + search + sort + filter | Diimplementasikan |
| Data Mahasiswa | Tambah | Form + Form Request + auto-hitung skor | Diimplementasikan |
| Data Mahasiswa | Edit | Form + validasi unique NIM (self-excluded) + hitung ulang | Diimplementasikan |
| Data Mahasiswa | Hapus | Konfirmasi SweetAlert2 + cascade skor + reset daftar | Diimplementasikan |
| Data Mahasiswa | Modal detail | Modal detail + skor terkini; rincian fuzzy di halaman Perhitungan | Diimplementasikan |
| Data Mahasiswa | Export Excel | `GET /mahasiswas/export` (XLSX, mengikuti filter) | Diimplementasikan |
| Mahasiswa | Validasi `required` saja | Validasi lengkap (panjang, rentang IPK, NIM unik, telepon) | Diperbaiki |
| Mahasiswa | NIM tidak unik | Unique index + validasi | Diperbaiki |
| Perhitungan | Hitung skor saat halaman dibuka | Auto-hitung saat simpan/ubah + tombol hitung ulang semua | Diperbaiki |
| Perhitungan | Fuzzy Tsukamoto (unit rupiah salah) | Fuzzy Tsukamoto standar, penghasilan dinormalisasi ke juta, skala 0–100 | Diperbaiki |
| Perhitungan | Duplikasi baris skor | Satu skor per mahasiswa (unique + upsert) | Diperbaiki |
| Perhitungan | List skor urut menurun | List peringkat + pagination + search + rincian aturan | Diimplementasikan |
| Perhitungan | Export Excel skor | `GET /beasiswa-scores/export` (XLSX + peringkat) | Diimplementasikan |
| Perhitungan | — | Rincian membership & kontribusi aturan (modal) | Baru |
| Laporan | Tidak ada permission export | Permission `report-export` + tombol berbasis permission | Diperbaiki |
| Pengguna | CRUD user + assign role (kode tanpa route/view) | Menu Pengguna: list, tambah, ubah, hapus, assign multi-role | Diselesaikan |
| Pengguna | — | Reset password oleh admin: menu "Reset Password" (`/reset-password-admin`, hanya Admin) + aksi cepat di daftar pengguna | Baru |
| Pengguna | — | Reset ke kata sandi default: `POST /users/{id}/reset-default` dan `POST /users/reset-default` (konfirmasi `RESET`, pelaku dikecualikan, audit) | Baru |
| Analisis | Reset manual database | Menu "Reset Data Analisis" (`analysis-reset`): pratinjau, konfirmasi `RESET`, transaksi, audit | Baru |
| Role | Hanya via seeder | Menu Role: CRUD + sinkronisasi permission per modul | Diselesaikan |
| RBAC | Admin saja; cek permission sebagian | 5 role (Admin, Operator, Verifikator, Komite, Mahasiswa); seluruh endpoint dicek middleware/policy; matrix di `role-permission-matrix.md` | Diperbaiki |
| RBAC | Permission product/role tidak dipakai | Permission domain baru; product dihapus | Diganti |
| Database | Tabel `siswas` kosong | Dropped | Tidak dibawa |
| Database | Tabel `products` scaffold | Dropped | Tidak dibawa |
| Database | FK migration tidak konsisten | Foreign key + cascade yang benar | Diperbaiki |
| UI | AdminLTE/Bootstrap/jQuery | Svelte 5 + Tailwind CSS 4, light teal, komponen reusable | Redesign |
| UI | Menu sidebar datar | Menu dikelompokkan per fungsi dengan subjudul dan garis pemisah | Diperbaiki |
| UI | Tombol ekspor berlabel teks | Aksi ekspor Excel berupa tombol ikon dengan tooltip fungsi | Diperbaiki |
| UI | Hanya mode terang | Mode terang/gelap lewat switch di Topbar & halaman autentikasi (persisten) | Baru |
| UI | Input angka bebas format | `NumberInput` + `utils/format.js`: pemisah ribuan `id-ID`, payload tetap angka mentah, kursor dipertahankan | Baru |
| UI | Footer ikut ter-scroll | Footer dashboard menempel di bawah viewport (`sticky bottom-0`) | Diperbaiki |
| Notifikasi | SweetAlert2 untuk semua proses | SweetAlert2 untuk aksi penting; toast untuk feedback cepat | Diperbaiki |
| Testing | Hanya contoh Laravel | Feature test API + build frontend + uji browser per role | Baru |
| Dokumentasi | README bawaan | 11 dokumen teknis + panduan `BacaDulu` di aplikasi | Baru |
| DSS | Tidak ada | Skema beasiswa multi-gelombang dengan kriteria, kuota bertingkat, dan workflow status | Baru |
| DSS | Fuzzy Tsukamoto hardcoded (unit rupiah) | Engine fuzzy Tsukamoto generik: variabel, membership function (linear_up/down, triangular, trapezoidal), rule AND/OR, defuzzifikasi; output wajib monoton | Baru |
| DSS | Tidak ada | Versioning konfigurasi + checksum + approve/lock sebelum dipakai | Baru |
| DSS | Tidak ada | Portal mahasiswa: daftar skema, apply, isi kriteria, unggah dokumen, submit | Baru |
| DSS | Tidak ada | Verifikasi dokumen & aplikasi oleh staf | Baru |
| DSS | Tidak ada | Simulasi what-if terisolasi + pembandingan antar simulasi | Baru |
| DSS | Tidak ada | Asesmen resmi: inferensi → peringkat → alokasi kuota → explainability | Baru |
| DSS | Tidak ada | Review & keputusan komite + finalisasi + audit log menyeluruh | Baru |
| DSS | Tidak ada | Halaman **Beasiswa Saya** untuk semua role (`GET /scholarship-results`): mahasiswa melihat hasil sendiri, staf memfilter seluruh pendaftar | Baru |
| DSS | Tidak ada | Panduan **Baca Dulu** (`/baca-dulu`): peran, alur 11 langkah, penjelasan Tsukamoto, peringkat, FAQ akordeon | Baru |
| Data demo | Data uji tidak realistis | Seeder deterministik: 20 mahasiswa, 11 aplikasi, asesmen resmi dengan tepat 5 penerima (`demo-data.md`) | Baru |

## Fitur yang Tidak Ada di Sistem Lama (tidak dibuat)

- Gelombang pendaftaran majemuk (saat ini satu periode per skema).
- Pembayaran/pencairan dana.
- Monitoring penerima dan status akademik berkelanjutan.
- Notifikasi email/WhatsApp.
- Import data massal dari Excel (hanya ekspor).

Fitur-fitur tersebut tidak ditemukan pada source code maupun database lama, sehingga
tidak diimplementasikan berdasarkan asumsi. Jika nanti dibutuhkan, arsitektur service
layer memudahkan penambahannya sebagai modul baru.

## Hasil Audit (29 November 2026)

Audit menyeluruh telah dilakukan; 10 bug ditemukan dan diperbaiki (1 Critical,
5 High, 4 Medium) — antara lain bypass versi draft pada asesmen, boundary
membership function degenerate, gerbang finalisasi komite, dan sinkronisasi
alokasi kuota dengan keputusan. Seluruh perhitungan Fuzzy Tsukamoto diverifikasi
terhadap kalkulator referensi independen. Test suite kini **170 test /
3848 assertion — PASS**. Detail lengkap: `docs/audit/` (bug-report,
fuzzy-mathematical-verification, regression-matrix, final-audit-report).

## Iterasi 2 Desember 2026

Penambahan fitur reset ke kata sandi default + kewajiban ganti sandi, Beasiswa
Saya, pembatasan role Mahasiswa ke portal, standar input numerik, perbaikan form
skema/edit skema, halaman Baca Dulu, dan data demo terverifikasi. Suite kembali
hijau: **170 test / 3848 assertion**, build frontend tanpa warning. Rincian hasil:
`docs/testing-report.md`; data demo: `docs/demo-data.md`.