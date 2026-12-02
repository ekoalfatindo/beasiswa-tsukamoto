# End-to-End Test Results — Scholarship DSS

Tanggal: 2026-11-29. Lingkungan test: SQLite in-memory + Sanctum.

## Workflow yang diuji otomatis (`DssFlowTest`)

```
Admin: buat skema → kriteria → variabel fuzzy → MF → rules → validate
     → buat versi → approve → lock
     → POST /assessments (official)
     → detail + ranking + explainability
Mahasiswa: GET /my/scholarships → apply → PUT values → submit
Admin/Verifikator: verify aplikasi → dokumen
Admin: POST /simulations (what-if, tidak mengubah official)
Komite: review → decide (override + reason) → finalize
Audit: audit_logs mencatat committee.decision & assessment.finalized
```

Hasil: **PASS** — assertion mencakup status assessment `completed`,
kandidat_count, urutan ranking (recommended/reserve), explainability
(trace rules + defuzzification), isolasi simulasi.

## Tambahan dari audit (`DssAuditFixesTest`)

- Assessment menolak `version_id` draft → 422.
- `saveValues` menolak criteria_id skema lain → 422.
- Submit menolak baris nilai kosong untuk kriteria wajib → 422.
- Apply ditolak sebelum `registration_start` → 422.
- Upload dokumen dengan `document_type` path traversal → 422.
- Finalize diblokir sampai semua kandidat berperingkat diputuskan → 422,
  lalu berhasil setelah lengkap → status `finalized`.
- Keputusan komite mensinkronkan `quota_allocations` (demosi → status &
  `allocated_at` diperbarui).

## Workflow yang TIDAK diuji E2E otomatis

- Export Excel/PDF laporan (backend ada, tanpa test).
- Simulasi compare endpoint (tanpa test).
- Publish hasil ke mahasiswa (endpoint ada; belum ada test E2E publish).
- Login UI browser pasca-audit (terakhir diverifikasi sebelum audit; tidak
  ada perubahan frontend sejak itu).
