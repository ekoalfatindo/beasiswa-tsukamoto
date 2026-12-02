# Security Audit — Scholarship DSS

Tanggal: 2026-11-29. Metode: inspeksi middleware/routes, review controller,
uji API lintas role via feature test, review upload/download file.

## Temuan & status

| ID | Area | Temuan | Severity | Status |
|---|---|---|---|---|
| SEC-001 | Assessment integrity | `version_id` draft bisa dipakai menjalankan assessment resmi | Critical | Fixed (BUG-002) |
| SEC-002 | Document download | Mahasiswa bisa mengunduh dokumen milik mahasiswa lain selama login | High | Fixed — owner-check + permission `application-list` untuk non-mahasiswa |
| SEC-003 | File upload | `document_type` menerima `../` → potensi path traversal | Medium | Fixed — regex `^[A-Za-z0-9_-]+$` (BUG-008) |
| SEC-004 | Mass assignment / lintas skema | `criteria_id` skema lain bisa disimpan ke aplikasi | Medium | Fixed — validasi ownership (BUG-005) |
| SEC-005 | Authorization | Seluruh endpoint admin memakai `permission` middleware Spatie + `auth:sanctum`; Mahasiswa dibatasi route `my/*` + ownership check di controller | — | Verified |
| SEC-006 | IDOR | `my/applications/{id}` dicek `authorizeOwnership` (mahasiswa_id user); `my/scholarships/{scheme}` scoped ke user | — | Verified (static + DssFlowTest) |
| SEC-007 | Auth | Login throttle 5/mnt; token Sanctum dicabut saat logout/hapus user; 401 JSON konsisten | — | Verified (AuthTest) |
| SEC-008 | SQL injection | Eloquent/query builder parameterized; tidak ada raw query dengan input user | — | Verified (static) |
| SEC-009 | XSS | Frontend Svelte escape by default; tidak ada `{@html}` pada data user | — | Verified (static) |
| SEC-010 | Audit tampering | `audit_logs` append-only via service; tidak ada endpoint update/delete | — | Verified (static) |
| SEC-011 | Data leakage | Resource API tidak mengekspos hash password/token; Mahasiswa tidak bisa akses konfigurasi fuzzy/assessment internal | — | Verified |
| SEC-012 | File access | Dokumen disimpan di private disk; download lewat endpoint berotorisasi, bukan URL publik | — | Verified |

## Catatan

- Privilege escalation lintas role diuji via `UserRoleTest` (role Mahasiswa
  read-only) dan `userWithPermissions` pada DssFlowTest.
- Direktori upload tidak dapat diakses langsung via web server (private disk).
- Tidak ditemukan kerentanan Critical/High yang tersisa.
