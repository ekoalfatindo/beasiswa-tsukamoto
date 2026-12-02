# Bug Report — Audit DSS

Audit date: 2026-11-29. Semua bug di bawah sudah diperbaiki dan diverifikasi oleh
regression test (`tests/Feature/DssAuditFixesTest.php`, `tests/Unit/RankingQuotaTest.php`,
`tests/Unit/ReferenceTsukamotoTest.php`).

| Bug ID | Severity | Module | Deskripsi | Root Cause | Fix | Status |
|---|---|---|---|---|---|---|
| BUG-001 | High | Fuzzy Engine | Membership function triangular/trapezoidal dengan parameter degenerate (a=b atau b=c) mengembalikan 0 pada titik puncak/batas, padahal fuzzy set peak harus bernilai 1. Contoh: `triangular(0,5,5)` di x=5 → 0 (seharusnya 1). | Urutan guard `x <= a`/`x >= c` mengevaluasi sebelum kasus puncak; pembagian `(x-a)/(b-a)` dengan b=a menghasilkan 0/0-guard yang salah cabang. | `MembershipFunctionService::triangular()` mengecek `$x === $b` lebih dulu; semua cabang degenerate mengembalikan 0 eksplisit tanpa div-by-zero. | Fixed + tested |
| BUG-002 | Critical | Assessment | `POST /schemes/{id}/assessments` dengan `version_id` menunjuk versi **draft** tetap menjalankan assessment resmi di atas konfigurasi yang belum disetujui. | `AssessmentService::run()` menerima version_id eksplisit tanpa memeriksa status approved/locked. | Versi eksplisit wajib berstatus `approved`/`locked`; selain itu dilempar `ValidationException`. | Fixed + tested |
| BUG-003 | High | Committee | `finalize` tidak memblokir assessment yang masih punya kandidat berperingkat tanpa keputusan komite; keputusan juga masih bisa diubah setelah finalized. | Variabel `$undecided` dihitung tapi tidak digunakan; `assertReviewable` tidak ada. | `finalize()` melempar 422 bila masih ada `results.rank != null` tanpa `committee_decisions`; `submitReview`/`decide` menolak assessment non-`completed`. | Fixed + tested |
| BUG-004 | High | Quota | Kandidat `reserve` tidak pernah dipromosikan ketika slot kuota tersisa setelah recommended didemosi oleh scope quota. | `QuotaAllocationService::allocate()` hanya satu pass; kandidat reserve di-skip. | Ditambah pass kedua yang mempromosikan kandidat reserve selama total + scope quota masih muat; kolom `scope_detail` ditambahkan ke `scholarship_quota_allocations` (migration `2026_11_29_130000`). | Fixed + tested |
| BUG-005 | High | Application | `saveValues` menerima `criteria_id` milik skema lain → nilai kriteria asing tercatat pada aplikasi. | Tidak ada validasi kepemilikan kriteria terhadap skema aplikasi. | `saveValues()` memverifikasi semua `criteria_id` termasuk `scheme->criteria()`; ID asing → 422. | Fixed + tested |
| BUG-006 | Medium | Application | Baris `scholarship_application_values` dengan semua kolom null tetap dianggap memenuhi kriteria `is_required` saat submit. | Cek kelengkapan hanya melihat keberadaan baris, bukan isi. | `InputResolver::requiredInputErrors()` hanya menghitung baris dengan minimal satu kolom non-null/non-kosong. | Fixed + tested |
| BUG-007 | Medium | Application | `registration_start`/`registration_end` pada skema tidak ditegakkan — aplikasi bisa dibuat di luar periode pendaftaran. | `assertRegistrationOpen()` hanya memeriksa status skema. | Periode tanggal dibandingkan dengan `now()->toDateString()`; di luar jendela → 422. | Fixed + tested |
| BUG-008 | Medium | Security | `document_type` bebas berisi `../` atau karakter path → potensi path traversal saat nama file dibentuk dari tipe dokumen. | Validasi hanya `string|max:60`. | Regex `^[A-Za-z0-9_-]+$` pada request validation. | Fixed + tested |
| BUG-009 | High | Committee | Keputusan komite tidak menyinkronkan `scholarship_quota_allocations` — demosi recommended→not_recommended meninggalkan alokasi `recommended` yang bertentangan. | `CommitteeService::decide()` tidak menyentuh tabel alokasi. | Dalam transaksi yang sama: status final direfleksikan ke `quota_allocations` (`allocated_at` di-null-kan saat bukan recommended; baris dibuat bila perlu). | Fixed + tested |
| BUG-010 | Medium | Assessment | `scope_detail` alokasi kuota tidak tersimpan (informasi scope yang dipakai hilang). | Kolom tidak ada di tabel. | Migration + model cast `array`. | Fixed |

## Catatan severity

- **Critical**: BUG-002 — integritas assessment resmi (konfigurasi belum disetujui bisa dipakai menilai).
- **High**: BUG-001 (boundary math), BUG-003, BUG-004, BUG-005, BUG-009 — salah hasil bisnis/keputusan.
- **Medium**: BUG-006–008, BUG-010 — edge case & hardening.

Tidak ada bug **Low** yang tersisa dari temuan audit ini.
