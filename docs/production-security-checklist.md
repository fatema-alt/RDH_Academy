# RDH Academy — Production Security Checklist

| Security Control | Status | Verification Evidence |
|---|---|---|
| **Route Authorization** | Verified | 146/146 admin routes protected by `auth` + `staff:*` (`EnsureStaffPermission`). |
| **IDOR / Record Scoping** | Verified | `CoursePolicy`, `BatchPolicy`, `EnrollmentPolicy`, `CrmLeadPolicy` block unassigned trainer/officer access with `403`. |
| **Privilege Escalation Prevention** | Verified | Users cannot modify own role; non-Super Admins cannot assign/edit `super-admin` or grant unheld permissions (`AdminRbacUpgradeTest`). |
| **CSRF Protection** | Verified | Enabled on all web routes; only `payment/eps/*` exempted for gateway POST callbacks. |
| **XSS & SQL Injection** | Verified | Blade `{{ }}` escaping throughout; Eloquent parameterized queries & `DB::raw` only on static expressions. |
| **Mass Assignment** | Verified | Explicit `$fillable` on all models; Form/Controller `$request->validate(...)` on inputs. |
| **File Upload Validation** | Verified | Image/file MIME & max-size validation (`max:5120` / `max:10240` / `max:20480`); private disk used for lesson resources & submissions. |
| **Secret Exposure** | Verified | `eps_password` and `eps_hash_key` never rendered in logs, System Health, or views (`FinalSecurityAndQaAuditTest`). |
| **Unauthorized Bulk Exports** | Verified | `admin.reports.students` requires both `reports.export` AND `students.view\|students.manage` (`AdminAnalyticsAndSystemTest`). |
| **Video & Device Security** | Verified | Tokenized streaming, single/configured concurrent playback, device limits, and login rate-limiting preserved (`DeviceSecurityAndIpPolicyTest`, `LoginSecurityTest`). |
| **Production App Settings** | Action Needed | Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` (when HTTPS active) in Hostinger `.env`. |
