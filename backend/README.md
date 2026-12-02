# Backend — e-Beasiswa Tsukamoto

REST API Laravel 13 untuk sistem beasiswa Fuzzy Tsukamoto.

## Setup

```bash
composer install
copy .env.example .env        # Linux/macOS: cp
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Database default: MySQL `tsukamoto_beasiswa`. Konfigurasi frontend memakai
`FRONTEND_URL` (default `http://localhost:5173`) untuk CORS.

## Perintah

| Perintah | Fungsi |
|---|---|
| `php artisan test` | Feature test (SQLite in-memory) |
| `./vendor/bin/pint` | Rapikan gaya kode |
| `php artisan route:list --path=api/v1` | Daftar endpoint |
| `php artisan migrate:fresh --seed` | Reset + data demo (120 mahasiswa) |

## Struktur

- `app/Services` — logika bisnis (fuzzy, mahasiswa, skor, dashboard, user, role).
- `app/Http/Controllers/Api/V1` — controller tipis.
- `app/Http/Requests` — validasi + otorisasi per aksi.
- `app/Policies` — otorisasi resource.
- `app/Support/ApiResponse.php` — envelope JSON konsisten.
- `routes/api.php` — seluruh endpoint `/api/v1`.

Dokumentasi API: [`../docs/api-documentation.md`](../docs/api-documentation.md).

## Akun Demo

- `admin@tsukamoto.test` / `Admin#12345`
- `operator@tsukamoto.test` / `Operator#12345`
- `mahasiswa@tsukamoto.test` / `Mahasiswa#12345`