# Installation Guide — e-Beasiswa Tsukamoto

Panduan memasang aplikasi di lingkungan lokal (Windows/Laragon) maupun server Linux.
Backend dan frontend adalah dua aplikasi terpisah.

## 1. Prasyarat

| Perangkat | Versi minimum |
|---|---|
| PHP | 8.4 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `intl`) |
| Composer | 2.x |
| MySQL / MariaDB | MySQL 8 |
| Node.js | 20 (diuji pada Node 24) |
| npm | 10 |

Di Laragon Windows, gunakan binary PHP 8.4 dan aktifkan ekstensi `intl` bila belum.
Nama database yang dipakai: `tsukamoto_beasiswa`.

## 2. Backend

```bash
cd backend
composer install
cp .env.example .env      # Windows: copy .env.example .env
php artisan key:generate
```

Sesuaikan `.env`:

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

Buat database `tsukamoto_beasiswa` (via Laragon/phpMyAdmin/CLI), lalu:

```bash
php artisan migrate --seed
```

Seeder membuat:

- **31 permission** dan **5 role**: Admin (semuanya), Operator (9), Verifikator (3),
  Komite (6), Mahasiswa (1: `scheme-list`);
- akun demo staf:
  - `admin@tsukamoto.test` / `Admin#12345`
  - `operator@tsukamoto.test` / `Operator#12345`
  - `verifikator@tsukamoto.test` / `Verifikator#12345`
  - `komite@tsukamoto.test` / `Komite#12345`
- **20 mahasiswa** + 5 akun portal (`mahasiswa@`, `budi@`, `eka@`, `kartika@`,
  `hendra@tsukamoto.test` / `Mahasiswa#12345`);
- skema `PRESTASI` lengkap (kriteria, variabel fuzzy, 9 rule, kuota) beserta
  **11 aplikasi** dan **asesmen resmi Fuzzy Tsukamoto** dengan tepat **5 penerima**,
  1 cadangan, dan 2 tidak lolos.

Rincian akun dan hasil perhitungan: `docs/demo-data.md`. Kata sandi default hasil
reset Admin adalah `Password123`; akun tersebut wajib mengganti kata sandi sebelum
melanjutkan. Untuk mengosongkan lalu mengisi ulang data demo:

```bash
php artisan migrate:fresh --seed
```

Jalankan server API:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Cek cepat: `GET http://127.0.0.1:8000/api/v1/auth/me` tanpa token harus
mengembalikan `401` JSON.

## 3. Frontend

```bash
cd frontend
npm install
cp .env.example .env      # Windows: copy .env.example .env
```

Isi `.env`:

```dotenv
VITE_API_URL=http://127.0.0.1:8000/api/v1
```

Jalankan mode pengembangan:

```bash
npm run dev
```

Buka `http://localhost:5173`, masuk dengan akun demo.

Build produksi:

```bash
npm run build
```

Hasil ada di `frontend/dist/` dan dapat disajikan oleh web server statis apa pun
(Nginx/Apache). SPA memakai History API, jadi arahkan semua path yang tidak ada
ke `index.html` (fallback SPA).

## 4. CORS dan Origin

Backend hanya mengizinkan origin pada `FRONTEND_URL` (default
`http://localhost:5173`). Bila frontend diakses dari port/domain lain, ubah
`FRONTEND_URL` di `.env` backend lalu:

```bash
php artisan config:clear
```

Header `Content-Disposition` di-expose agar frontend bisa membaca nama file XLSX.

## 5. Konfigurasi Produksi

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.contoh.ac.id
FRONTEND_URL=https://beasiswa.contoh.ac.id
```

Langkah umum:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan permission:cache-reset
```

- Gunakan HTTPS untuk backend dan frontend.
- Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis proses web server.
- Jangan menyalin `.env` pengembangan (berisi APP_KEY dan kredensial) ke server.
- Token Sanctum berlaku 24 jam; sesuaikan `SANCTUM_EXPIRATION` bila perlu.

## 6. Perintah Penting

| Perintah | Fungsi |
|---|---|
| `php artisan migrate --seed` | Migrasi + data awal |
| `php artisan test` | Suite feature test (170 test, 3848 assertion) |
| `./vendor/bin/pint --test` | Cek gaya kode |
| `npm run build` | Build frontend produksi |

## 7. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Login gagal dari frontend, cURL berhasil | Origin tidak cocok dengan `FRONTEND_URL` | Samakan origin, `php artisan config:clear` |
| `419`/CSRF | Memakai route web, bukan API | Gunakan `/api/v1`, tidak perlu CSRF |
| `500 Route [login] not defined` | Token tidak valid tanpa header JSON | Sudah diperbaiki: route `api/*` selalu JSON 401 |
| Skor tidak muncul | Data lama sebelum auto-hitung | Tekan **Hitung ulang** atau `php artisan db:seed --class=BeasiswaScoreSeeder` |
| Asset/font 404 setelah deploy | Base path salah | Sajikan `dist/` di root domain frontend |
| Login berhasil tetapi semua halaman `403` `password_change_required` | Kata sandi direset Admin ke default | Buka halaman **Ubah Password**; akun hanya boleh mengakses `/auth/me`, `/auth/logout`, `/auth/change-password` sampai kata sandi diganti |
| `Class "IntlDateFormatter" not found` | Ekstensi `intl` nonaktif | Aktifkan `extension=intl` di `php.ini` |