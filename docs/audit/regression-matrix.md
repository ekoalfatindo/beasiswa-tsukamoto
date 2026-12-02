# Regression Matrix — Perubahan Audit DSS

Setiap perubahan diuji dengan targeted test + full suite (`php artisan test`,
122 test / 3509 assertion — PASS setelah semua fix).

| Change ID | Changed Module | Affected Features | Test Required | Result |
|---|---|---|---|---|
| CH-001 | MembershipFunctionService (triangular boundary) | Fuzzification, semua assessment, explainability | Unit: degenerate params, invariants 0–1, peak=1 | Passed |
| CH-002 | AssessmentService::run (version gate) | Assessment run, ranking, quota, committee | Feature: draft version_id → 422; DssFlowTest full flow | Passed |
| CH-003 | CommitteeService (finalize gate + decide lock + quota sync) | Committee review, finalize, quota allocations, audit | Feature: finalize blocked → decide all → finalize OK; allocation sync | Passed |
| CH-004 | QuotaAllocationService (pass-2 backfill) + migration scope_detail | Quota allocation, reserve promotion, ranking report | Unit: scoped demote/backfill/no-double-allocation | Passed |
| CH-005 | ApplicationService::saveValues (criteria ownership) | Application portal, dynamic form | Feature: foreign criteria_id → 422 | Passed |
| CH-006 | InputResolver::requiredInputErrors (non-empty rows) | Application submit, eligibility | Feature: empty value row → submit 422 | Passed |
| CH-007 | ApplicationService::assertRegistrationOpen (date window) | Application portal | Feature: registration_start future → apply 422 | Passed |
| CH-008 | ApplicationController::uploadDocument (regex) | Document upload | Feature: `../../etc/passwd` → 422 | Passed |
| CH-009 | ApplicationController::downloadDocument (SEC-002, sesi sebelumnya) | Document download authorization | Feature existing + static review | Passed |
| CH-010 | RuleValidationService (inactive variable warning) | Config validation endpoint | DssFlowTest validate endpoint | Passed |

## Suite regression

- `tests/Unit/ReferenceTsukamotoTest.php` — 16 test: produksi vs kalkulator referensi independen (9 kasus input), 2 kasus weighted-average manual, zero-firing, inactive rule, invariants MF degenerate, reproducibility.
- `tests/Unit/RankingQuotaTest.php` — 7 test: descending rank, null-score exclusion, tie + competition ranking, tie-breaker, classify quota/reserve, scoped allocation + backfill, no double allocation.
- `tests/Feature/DssAuditFixesTest.php` — 7 test reproduksi bug (semua skenario gagal-sebelum-fix kini pass).
- Full suite: **122 tests, 3509 assertions — OK** (sebelum audit: 91 tests).
