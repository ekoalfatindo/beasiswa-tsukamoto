# Fuzzy Test Cases — Matriks Pengujian Matematis

Kasus uji dieksekusi di `tests/Unit/ReferenceTsukamotoTest.php` dan
`tests/Unit/RankingQuotaTest.php`. Expected value dihitung manual atau oleh
kalkulator referensi independen — bukan production service.

| Case | Skenario | Expected | Aktual | Status |
|---|---|---|---|---|
| A | Dua rule aktif, α=0.5, output sama z=65 | Z=65.0, num=65, den=1 | Z=65.0 | Pass |
| B | Rule output campuran (good/bad), α=0.75 | Z=53.75 | Z=53.75 | Pass |
| C | Input di domain min/max & boundary MF | μ sesuai formula textbook | Sesuai | Pass |
| D | Overlapping membership (ipk=3.0 → low+high) | Kedua μ dihitung | Sesuai referensi | Pass |
| E | AND rule → α=min | Diverifikasi per rule di trace | Sesuai | Pass |
| F | OR rule → α=max | Diverifikasi per rule di trace | Sesuai | Pass |
| G | Output linear_up inverse | z=a+α(b−a) | Sesuai | Pass |
| H | Output linear_down inverse | z=b−α(b−a) | Sesuai | Pass |
| I | Semua rule α=0 | `no_applicable_rule`, score null | Sesuai | Pass |
| J | Konfigurasi invalid (domain, params, output non-monoton, rule kosong, duplikat) | `RuleValidationService` error | Error dihasilkan | Pass |
| K | Presisi raw vs display vs ranking | Ranking pakai raw score | Diverifikasi | Pass |
| L | Reproducibility input+config sama | Output identik | `assertSame` lulus | Pass |
| M | MF degenerate (a=b / b=c) | Peak=1, tanpa div-by-zero, μ∈[0,1] | Diperbaiki (BUG-001) | Pass |
| N | Ranking: descending, null terakhir, tie competition, tie-breaker ipk | Sesuai | Sesuai | Pass |
| O | Kuota: total, scope fakultas, demote overflow, backfill reserve | Sesuai | Sesuai | Pass |
| P | Double allocation | Tidak terjadi | 3 alokasi unik untuk kuota 3 | Pass |

## Catatan

- 9 kombinasi input pada `inferenceCases` dibandingkan production vs
  referensi untuk score, α per rule, dan z per rule (delta 1e-3/1e-5/1e-4).
- Invariant sweep: 5 set parameter (termasuk degenerate) × sweep x →
  assert `0 ≤ μ ≤ 1`, non-NaN, non-Infinity.
