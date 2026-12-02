# Frontend — e-Beasiswa Tsukamoto

SPA Svelte 5 + Vite 8 + Tailwind CSS 4 untuk konsumsi REST API backend.

## Setup

```bash
npm install
copy .env.example .env        # Linux/macOS: cp
npm run dev
```

`.env`:

```dotenv
VITE_API_URL=http://127.0.0.1:8000/api/v1
```

Backend harus berjalan di `http://127.0.0.1:8000` dan `FRONTEND_URL` backend
mengarah ke `http://localhost:5173`.

## Perintah

| Perintah | Fungsi |
|---|---|
| `npm run dev` | Server pengembangan (HMR) |
| `npm run build` | Build produksi ke `dist/` |
| `npm run preview` | Pratinjau hasil build |

## Struktur

```text
src/
├── App.svelte              # shell, guard login/permission, routing
└── lib/
    ├── api/client.js       # fetch + token + 401 handler
    ├── components/ui/      # Button, Input, Modal, Pagination, dll.
    ├── components/layout/  # AppShell, Sidebar, Topbar
    ├── pages/              # Login, Dashboard, Mahasiswa, Skor, Users, Roles
    ├── stores/             # auth, toast
    ├── router.svelte.js    # History API router
    ├── routes.js           # metadata route + permission
    └── utils/format.js     # Rupiah, tanggal, angka
```

Konvensi dan panduan kontribusi: [`../docs/development-guide.md`](../docs/development-guide.md).

Catatan: SPA memakai History API; saat deploy, arahkan fallback semua path ke
`index.html`.