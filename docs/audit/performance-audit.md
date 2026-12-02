# Performance Audit — Scholarship DSS

Tanggal: 2026-11-29.

## Yang diperiksa

- N+1 query: relasi utama di-eager-load (`with`) pada index/show assessment,
  applications, schemes. Fuzzy math murni in-memory (tidak query per kandidat).
- Index: migration memiliki index pada FK dan kolom filter umum
  (`assessment_id`, `scheme_id`, `application_id`, `status`).
- Pagination: semua endpoint list memakai `paginate()`.
- Export: streaming/collection export untuk dataset sedang.

## Hasil

| Area | Status | Catatan |
|---|---|---|
| Assessment batch (per candidate) | Pass (code review) | Engine in-memory; input resolve eager-load `values.criterion`, `mahasiswa` |
| Ranking/Quota | Pass (unit test) | Operasi O(n log n) sorting + O(n) alokasi |
| Index & pagination | Pass | Tidak ada full-table scan pada path utama |
| Large payload | Pass | Resource ringkas; detail trace hanya per-kandidat via explainability |

## Belum diuji (jujur)

- **Load test dataset besar** (100/500/1000/5000 kandidat) — belum dilakukan;
  memerlukan environment staging dengan data realistis.
- **Concurrent assessment runs** — belum diuji; saat ini tidak ada lock per
  skema (dua run bersamaan menghasilkan dua assessment terpisah — by design,
  tetapi bisa jadi beban CPU).
- Rekomendasi: load test sebelum UAT produksi; pertimbangkan queue/job untuk
  assessment >500 kandidat bila diperlukan.
