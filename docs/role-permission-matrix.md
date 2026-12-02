# Role & Permission Matrix — e-Beasiswa Tsukamoto

Dokumen ini adalah acuan otorisasi: role apa yang ada, permission apa yang
melekat, dan di lapisan mana akses ditegakkan. Sumber kebenaran ada di
`backend/database/seeders/RolePermissionSeeder.php` dan route
`backend/routes/api.php`.

## 1. Role

| Role | Fokus | Jumlah permission |
|---|---|---|
| **Admin** | Seluruh konfigurasi, pengguna, role, reset kata sandi, reset analisis | 31 (semua) |
| **Operator** | Data mahasiswa, skor, verifikasi berkas, ekspor | 9 |
| **Verifikator** | Verifikasi aplikasi & dokumen | 3 |
| **Komite** | Simulasi, asesmen, review, keputusan, finalisasi | 6 |
| **Mahasiswa** | Portal mahasiswa (skema, pendaftaran, hasil sendiri) | 1 |

Akun staf demo dibuat `RolePermissionSeeder`; akun mahasiswa dibuat
`MahasiswaSeeder` dengan `users.mahasiswa_id` terisi.

## 2. Matriks Permission

| Permission | Admin | Operator | Verifikator | Komite | Mahasiswa |
|---|:---:|:---:|:---:|:---:|:---:|
| `mahasiswa-list` | ✓ | ✓ | — | — | — |
| `mahasiswa-create` | ✓ | ✓ | — | — | — |
| `mahasiswa-edit` | ✓ | ✓ | — | — | — |
| `mahasiswa-delete` | ✓ | — | — | — | — |
| `beasiswa-list` | ✓ | ✓ | — | — | — |
| `beasiswa-calculate` | ✓ | ✓ | — | — | — |
| `report-export` | ✓ | ✓ | — | — | — |
| `user-list` | ✓ | — | — | — | — |
| `user-create` | ✓ | — | — | — | — |
| `user-edit` | ✓ | — | — | — | — |
| `user-delete` | ✓ | — | — | — | — |
| `user-reset-password` | ✓ | — | — | — | — |
| `role-list` | ✓ | — | — | — | — |
| `role-create` | ✓ | — | — | — | — |
| `role-edit` | ✓ | — | — | — | — |
| `role-delete` | ✓ | — | — | — | — |
| `scheme-list` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `scheme-create` | ✓ | — | — | — | — |
| `scheme-edit` | ✓ | — | — | — | — |
| `scheme-approve` | ✓ | — | — | — | — |
| `fuzzy-config` | ✓ | — | — | — | — |
| `rule-manage` | ✓ | — | — | — | — |
| `application-list` | ✓ | ✓ | ✓ | ✓ | — |
| `verification-verify` | ✓ | ✓ | ✓ | — | — |
| `simulation-run` | ✓ | — | — | ✓ | — |
| `assessment-list` | ✓ | ✓ | — | ✓ | — |
| `assessment-run` | ✓ | — | — | — | — |
| `committee-review` | ✓ | — | — | ✓ | — |
| `committee-decide` | ✓ | — | — | ✓ | — |
| `audit-view` | ✓ | — | — | — | — |
| `analysis-reset` | ✓ | — | — | — | — |

Catatan:

- Kriteria, kuota, dan versi konfigurasi memakai `scheme-edit` /
  `scheme-approve` (tidak ada permission terpisah).
- `assessment-list` hanya untuk membaca hasil; menjalankan asesmen memerlukan
  `assessment-run` (Admin).
- Mahasiswa **tidak** memiliki `application-list`, sehingga tidak dapat membuka
  `/applications`, `/mahasiswas`, `/beasiswa-scores`, `/users`, `/audit-logs`,
  maupun konfigurasi DSS.

## 3. Endpoint Portal Mahasiswa

| Endpoint | Aturan akses |
|---|---|
| `GET /my/scholarships`, `/my/scholarships/{id}` | login; hanya skema `open_registration` |
| `POST /my/scholarships/{id}/apply` | login; aplikasi selalu milik `users.mahasiswa_id` |
| `PUT /my/applications/{id}/values`, `POST .../submit`, `POST .../documents` | login; kepemilikan aplikasi diperiksa |
| `GET /documents/{id}/download` | pemilik dokumen atau staf dengan `application-list` |
| `GET /scholarship-results` | mahasiswa: hanya milik sendiri; staf: wajib `application-list` |

## 4. Lapisan Penegakan

1. **Middleware route** — `auth:sanctum` + `permission:<nama>` pada setiap
   endpoint staf. Tidak ada endpoint staf yang hanya mengandalkan UI.
2. **Policy** — `MahasiswaPolicy`, `UserPolicy`, `RolePolicy`,
   `BeasiswaScorePolicy` memeriksa permission pada aksi `view/viewAny/create/
   update/delete/resetPassword`.
3. **FormRequest `authorize()`** — mis. `ResetUserPasswordDefaultRequest`
   memeriksa `resetPassword` terhadap akun target, `ResetAllUserPasswordDefaultRequest`
   memeriksa `user-reset-password`.
4. **Scope kepemilikan** — `ScholarshipResultController` dan
   `DashboardController` memaksa `mahasiswa_id` dari pengguna yang login;
   parameter klien diabaikan (anti-IDOR).
5. **Middleware `password.changed`** — akun dengan `must_change_password`
   hanya boleh mengakses `/auth/me`, `/auth/logout`, `/auth/change-password`.
6. **Frontend** — sidebar menyembunyikan menu tanpa permission, tetapi ini
   hanya kosmetik; backend tetap menolak.

## 5. Tidak Ada Privilege Escalation

- Mahasiswa tidak dapat mengubah role/permission sendiri: endpoint
  `/roles`, `/permissions`, dan `/users/*` memerlukan permission khusus.
- Mahasiswa tidak dapat melihat atau mengubah data mahasiswa lain; filter
  `mahasiswa_id` dari klien diabaikan pada `/scholarship-results`.
- `confirm_email` wajib cocok pada reset satu akun; reset massal memerlukan
  konfirmasi literal `RESET` dan mengecualikan akun pelaku sehingga Admin
  tidak terkunci.
- Role Admin tidak dapat dihapus dan Admin terakhir tidak dapat dihapus atau
  diturunkan rolenya.

## 6. Menambah Permission Baru

1. Tambahkan nama permission di `RolePermissionSeeder` dan sinkronkan ke role
   yang berhak (Admin selalu seluruh permission).
2. **Penting untuk instalasi yang sudah berjalan**: seeder idempotent tidak
   memberi permission baru ke role yang sudah ada. Tambahkan data migration
   yang membuat permission tersebut dan menyinkronkannya ke Admin.
3. Pasang middleware `permission:<nama>` pada route dan gunakan permission yang
   sama di frontend (`auth.can()` / filter sidebar).
4. Perbarui jumlah permission yang diuji di `AuthTest` dan `UserRoleTest`, lalu
   jalankan `php artisan test`.

## 7. Verifikasi

| Test | Fokus |
|---|---|
| `StudentPortalAccessTest` | Mahasiswa ditolak di endpoint staf, dapat membuka portal, dashboard hanya data sendiri |
| `ScholarshipResultTest` | Scope mahasiswa, filter staf, 403 tanpa `application-list`, tamu 401 |
| `ForcedPasswordChangeTest` | Reset default satu/bulk, konfirmasi, pencabutan sesi, flag wajib ganti, audit |
| `UserRoleTest` | Permission role Mahasiswa hanya `scheme-list`; CRUD role & proteksi Admin |
| `DemoDataSeederTest` | Akun mahasiswa hanya melihat hasil sendiri; staf melihat seluruh pendaftar |
