# Verifikasi Matematis Fuzzy Tsukamoto

Metode: kalkulator referensi independen (`tests/Unit/ReferenceTsukamotoTest.php`)
yang mengimplementasikan formula textbook secara terpisah dari production engine.
Expected value TIDAK dihitung dengan service produksi — bug engine tidak dapat
menyelundup ke expected result.

## 1. Membership Function

| Tipe | Formula | Status |
|---|---|---|
| linear_up | `x<=a→0; x>=b→1; else (x-a)/(b-a)` | Verified vs referensi |
| linear_down | `x<=a→1; x>=b→0; else (b-x)/(b-a)` | Verified vs referensi |
| triangular | piecewise a/b/c, peak=1 | Verified — BUG-001 (degenerate a=b/b=c) diperbaiki; peak selalu 1 |
| trapezoidal | rising/plateau/falling a,b,c,d | Verified — boundary konsisten, tanpa div-by-zero |

Invariants `0 ≤ μ(x) ≤ 1`, non-NaN, non-Infinity diuji sweep `x ∈ [-2, 8]` step 0.13
untuk 5 kombinasi parameter degenerate + non-degenerate → 3004 assertion lulus.

`paramsAreValid` menolak parameter tidak terurut dan semua-sama; `isMonotonic`
hanya menerima linear_up/linear_down → output non-monoton (triangular/trapezoidal)
ditolak `RuleValidationService` dengan error `non_monotonic_output`.

## 2. Inverse (z-value)

- `linear_up`: `z = a + α(b−a)` — Verified.
- `linear_down`: `z = b − α(b−a)` — Verified.
- α di-clamp ke [0,1]; tipe non-monoton dilempar exception.

## 3. Rule Evaluation (α-predicate)

- AND → `min(conditions)`, OR → `max(conditions)` — Verified vs referensi.
- Rule `is_active=false` tidak dievaluasi — tested.
- Kondisi dengan variabel/ MF tidak dikenal → α diperlakukan 0 (dan dilaporkan
  error oleh RuleValidationService).

## 4. Defuzzifikasi

`Z = Σ αᵢzᵢ / Σ αᵢ` — Verified. Kasus manual:

- **Case A** (2 rule AND+OR, α=0.5, z=65): Z = 65.000 — assert delta 1e-6.
- **Case B** (output campuran good/bad, α=0.75): Z = 53.75 — assert delta 1e-6.
- **Case I** (semua α=0): status `no_applicable_rule`, score null — BUKAN skor 0.

## 5. Konsistensi explainability

`ScholarshipAssessmentResult` menyimpan trace per rule (alpha, z, kontribusi)
yang dihasilkan engine yang sama dengan perhitungan score — explainability
endpoint membaca trace tersimpan, bukan menghitung ulang dengan formula lain.
Assertion pada DssFlowTest memverifikasi `detail.rules` dan `defuzzification`
(numerator/denominator) ada dan score tidak null.

## 6. Ranking score integrity

`RankingService::rank()` memakai `score` mentah (bukan nilai display/rounded);
`sort_values` menyediakan field tie-breaker; kandidat `score=null` /
`no_applicable_rule` mendapat `rank=null` dan tidak masuk klasifikasi
recommended/reserve. Tie → competition ranking (rank sama, peringkat berikutnya
loncat) — diverifikasi unit test.

## 7. Reproducibility

Input + konfigurasi identik → output identik (assert `assertSame` pada score dan
seluruh defuzzification) — tested.

## Hasil

| Area | Hasil |
|---|---|
| Membership function (4 tipe + degenerate) | Pass |
| Fuzzifikasi & normalisasi | Pass |
| α-predicate AND/OR | Pass |
| z-value inverse | Pass |
| Defuzzifikasi weighted average | Pass |
| Zero firing → invalid (bukan 0) | Pass |
| Output non-monoton ditolak | Pass (RuleValidationService) |
| Explainability = trace tersimpan | Pass |
| Ranking memakai raw score | Pass |
| Reproducibility | Pass |
