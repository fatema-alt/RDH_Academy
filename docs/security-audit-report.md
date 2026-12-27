# RDH Academy — Security Audit Report

**Audit Date:** 2026-12-27  
**Branch:** `feature/admin-rbac-upgrade`

---

## 1. Route & Authorization Audit
- **Total Routes:** 213 (`php artisan route:list --json`)
- **Duplicate Route Names:** 0
- **Admin Routes:** 146 — **100% protected** by `auth` and `staff:*` (`EnsureStaffPermission` middleware).
- **Record-Level Authorization (IDOR Prevention):**
  - `CoursePolicy` & `BatchPolicy` & `EnrollmentPolicy`: Scoped trainers (`instructor` / `trainer`) receive `403 Forbidden` when accessing unassigned courses, batches, attendance, or students.
  - `CrmLeadPolicy`: Scoped `admission-officer` users receive `403 Forbidden` on leads not assigned to them.
  - `RolePolicy` + `AdminCommerceController`: Prevents self-role modification (`403`), prevents non-Super Admins from assigning/editing `super-admin` (`403`), and blocks privilege escalation when creating/editing custom roles (`403`).

## 2. Financial & Payment Security
- **Server-Side Verification:** EPS callbacks verify via server-to-server `CheckMerchantTransactionStatus`; manual callbacks use HMAC-SHA256 signature verification; browser redirects never independently confirm payments.
- **Idempotency & Locking:** `PaymentVerificationService` uses `DB::transaction` + `lockForUpdate()` and checks `status === 'paid'` to prevent duplicate enrollments or coupon increments.
- **Refund Separation:** `payments.refund.initiate` is separated from `payments.refund.approve`; non-Super Admins cannot approve their own initiated refund.
- **Audit Trail:** All payment verifications, reconciliations, refunds, role changes, and bulk exports are recorded in `audit_logs`.

## 3. Video & Device Security
- Verified via `DeviceSecurityAndIpPolicyTest` and `RdhAcademySpecificationTest`:
  - Tokenized streaming, token expiration, refunded/revoked enrollment blocking, concurrent playback limits, and non-blocking IP monitoring remain untouched and passing.

## 4. Secrets, Backup Safety & Exports
- **Secrets:** `eps_password` and `eps_hash_key` are never rendered in System Health, Logs, or public views (`FinalSecurityAndQaAuditTest` verified).
- **Backups:** Stored privately in `storage/app/private/backups`; `restore()` requires `super-admin` or `backups.manage`, explicit `RESTORE` + filename confirmation, and **blocks automatic production overwrites** (`app()->environment('production')` returns `403`).
- **Exports:** Bulk Student CSV export requires **both** `reports.export` and `students.view|students.manage` (`403` for `report-analyst` without student access).
