# Feature Inventory — Scholarship DSS

Audit date: 2026-11-29
Method: Full source inspection of backend (Laravel 13, PHP 8.4) and frontend (Svelte 5), database migrations, services, tests, and API routes.

Legend: Backend = endpoint + service exists; Frontend = page/component wired to API; BL = business logic implemented; Test = dedicated automated test.

| ID | Module | Feature | Backend | Frontend | BL | Test | Status |
|---|---|---|---|---|---|---|---|
| F-001 | Auth | Login (Sanctum token, throttle 5/min) | Yes | Yes (Login.svelte) | Yes | AuthTest | Verified |
| F-002 | Auth | Logout (revoke current token) | Yes | Yes | Yes | AuthTest | Verified |
| F-003 | Auth | Session/me (token refresh identity) | Yes | Yes | Yes | AuthTest | Verified |
| F-004 | Auth | Password validation via Hash::check | Yes | Yes | Yes | — | Verified (static) |
| F-005 | User | CRUD + search + pagination | Yes | Yes (Users.svelte) | Yes | UserRoleTest | Verified |
| F-006 | User | Role assignment | Yes | Yes | Yes | UserRoleTest | Verified |
| F-007 | Role | CRUD + permission assignment | Yes | Yes (Roles.svelte) | Yes | UserRoleTest | Verified |
| F-008 | Role | Permission list | Yes | Yes | Yes | — | Verified |
| F-009 | Role | API authorization (policies + permission middleware) | Yes | n/a | Yes | UserRoleTest | Verified |
| F-010 | Mahasiswa | CRUD + filter + sort + pagination | Yes | Yes (MahasiswaList/Form) | Yes | MahasiswaTest | Verified |
| F-011 | Mahasiswa | Excel export | Yes | Yes | Yes | — | Not Tested (export not covered by test) |
| F-012 | Beasiswa (legacy) | Tsukamoto fixed-rules scoring (IPK + income) | Yes | Yes (Scores.svelte) | Yes | TsukamotoServiceTest | Verified (math independently re-verified) |
| F-013 | Beasiswa (legacy) | Recalculate all / single | Yes | Yes | Yes | BeasiswaScoreTest | Verified |
| F-014 | Beasiswa (legacy) | Score export | Yes | Yes | Yes | — | Not Tested |
| F-015 | Dashboard | Aggregated stats | Yes | Yes | Yes | DashboardTest | Verified |
| F-016 | Scheme | CRUD + status transition workflow | Yes | Yes (Schemes/Detail) | Yes | DssFlowTest | Verified |
| F-017 | Scheme | Configuration versioning (snapshot + checksum) | Yes | Yes (Versi tab) | Yes | DssFlowTest | Verified |
| F-018 | Scheme | Version approve/lock | Yes | Yes | Yes | DssFlowTest | Verified |
| F-019 | Scheme | Config validation endpoint | Yes | Yes | Yes | DssFlowTest | Verified |
| F-020 | Criteria | CRUD, category options, source, fuzzy-input flags | Yes | Yes | Yes | DssFlowTest (indirect) | Partial — no dedicated test for category mapping |
| F-021 | Fuzzy Variable | CRUD, domain, normalization | Yes | Yes | Yes | DssFlowTest (indirect) | Verified |
| F-022 | Membership Function | CRUD 4 types + chart sampling | Yes | Yes (MembershipChart) | Yes | MembershipFunctionServiceTest | Verified |
| F-023 | Rule Base | CRUD + toggle + conditions + output | Yes | Yes | Yes | DssFlowTest (indirect) | Verified |
| F-024 | Rule Base | Validation (empty, unknown refs, duplicates, coverage) | Yes | Yes | Yes | DssFlowTest | Verified |
| F-025 | Quota | CRUD (total/fakultas/prodi scopes) | Yes | Yes | Yes | DssFlowTest (quota count asserted) | Partial |
| F-026 | Application Portal | Browse open schemes | Yes | Yes (StudentScholarships) | Yes | DssFlowTest | Verified |
| F-027 | Application Portal | Start draft application | Yes | Yes (ApplyForm) | Yes | DssFlowTest | Verified |
| F-028 | Application Portal | Dynamic form values save | Yes | Yes | Yes | DssFlowTest | Verified |
| F-029 | Application Portal | Submit w/ required values + docs check (empty rows rejected, registration window enforced) | Yes | Yes | Yes | DssFlowTest + DssAuditFixesTest | Verified |
| F-030 | Application Portal | Document upload (private disk, 5MB, MIME whitelist) | Yes | Yes | Yes | DssFlowTest | Verified |
| F-031 | Documents | Verify/reject/under-review + history | Yes | Yes | Yes | DssFlowTest | Verified |
| F-032 | Documents | Download (owner-scoped + permission check) | Yes | Yes | Yes | DssAuditFixesTest | Verified (SEC-002 fixed) |
| F-033 | Verification | Application approve / revision / reject | Yes | Yes | Yes | DssFlowTest | Verified |
| F-034 | Simulation | Run with live snapshot + quota override | Yes | Yes | Yes | DssFlowTest | Verified |
| F-035 | Simulation | Compare two simulations | Yes | Yes | Yes | — | Not Tested (no automated test) |
| F-036 | Simulation | Isolation from official assessment | Yes | n/a | Yes | DssFlowTest | Verified |
| F-037 | Assessment | Run official assessment on locked/approved version (draft version_id rejected) | Yes | Yes | Yes | DssFlowTest + DssAuditFixesTest | Verified |
| F-038 | Assessment | Config snapshot validation gate | Yes | n/a | Yes | DssFlowTest | Verified |
| F-039 | Assessment | Per-candidate result + full calculation trace | Yes | Yes | Yes | DssFlowTest | Verified |
| F-040 | Explainability | Rule-level trace (alpha, z, weighted, defuzz) | Yes | Yes (explain modal) | Yes | DssFlowTest (basic) | Partial — assertions weak (see BUG-004) |
| F-041 | Ranking | Score desc + tie-breaker policy + ties | Yes | Yes | Yes | DssFlowTest | Verified (rank asserted) |
| F-042 | Ranking | Invalid/no-score candidates excluded from ranks | Yes | n/a | Yes | RankingQuotaTest | Verified |
| F-043 | Quota Allocation | Total + scoped allocation, demote overflow, reserve backfill | Yes | n/a | Yes | RankingQuotaTest | Verified |
| F-044 | Committee | Review submission | Yes | Yes | Yes | DssFlowTest | Verified |
| F-045 | Committee | Decide per candidate (override w/ mandatory reason) | Yes | Yes | Yes | DssFlowTest | Verified |
| F-046 | Committee | Finalize (blocked until all ranked candidates decided; decisions locked after finalize) | Yes | Yes | Yes | DssFlowTest + DssAuditFixesTest | Verified (BUG-003 fixed) |
| F-047 | Audit Trail | Append-only log of all DSS actions | Yes | Yes (audit-logs endpoint) | Yes | — | Not Tested (no dedicated test; audit view has no frontend page) |
| F-048 | Reporting | Assessment ranking report view | Yes | Yes | Yes | — | Not Tested |
| F-049 | Reporting | Score export (Excel) | Yes | Yes | Yes | — | Not Tested |
| F-050 | Frontend | Permission-based menu rendering | n/a | Yes | n/a | — | Verified (static) |
| F-051 | Frontend | Loading/error/empty states | n/a | Yes | n/a | — | Verified (static) |
| F-052 | Frontend | Toast + SweetAlert confirmations | n/a | Yes | n/a | — | Verified (static) |
| F-053 | Frontend | Audit log admin page | No backend page route needed (API exists) | No page | n/a | — | Not Implemented (frontend) |

## Notes

1. **Audit-log API exists but has no frontend page** — the endpoint `/audit-logs` is reachable but no UI menu/page renders it. Feature F-053 is backend-verified, frontend-missing.
2. **Simulation compare API has no dedicated test.**
3. **Category criteria mapping** (InputResolver category → numeric via `category_options.fuzzy_value`) lacks a direct test.
4. All "Verified" statuses for DSS flow features are backed by `DssFlowTest`, which exercises the real HTTP endpoints against a real (SQLite) database with real services — no mocks over business logic.
