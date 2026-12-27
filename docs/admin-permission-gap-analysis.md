# RDH Academy — Admin Permission & Security Gap Analysis

## 1. Current RBAC State (`DatabaseSeeder.php`, `User.php`, `EnsureStaffPermission.php`)

### Current 5 Roles
1. `super-admin` — Bypasses all permission checks (`User::hasPermission()` returns `true` immediately).
2. `course-manager` — `admin.dashboard`, `courses.manage`, `batches.manage`, `reports.view`.
3. `instructor` — `admin.dashboard`, `courses.manage`, `batches.manage`.
4. `support-staff` — `admin.dashboard`, `students.manage`, `support.manage`, `orders.manage`.
5. `student` — Learner account (no admin permissions).

### Current 10 Permissions
`admin.dashboard`, `courses.manage`, `batches.manage`, `students.manage`, `orders.manage`, `content.manage`, `support.manage`, `reports.view`, `roles.manage`, `logs.view`.

---

## 2. Critical Security & Architectural Findings

### E1. `User::isStaff()` is Hardcoded (`app/Models/User.php:68-71`)
```php
public function isStaff(): bool
{
    return $this->hasRole(['super-admin', 'course-manager', 'instructor', 'support-staff']);
}
```
- **Impact:** Any new role created in the database (e.g., `finance-manager`, `marketing-manager`, `content-editor`) will **always fail** `EnsureStaffPermission` with `403 Unauthorized staff access` even if granted `admin.dashboard` and other permissions.
- **Fix:** Determine staff status via `$this->roles()->where('is_staff', true)->exists()` (or checking `hasPermission('admin.dashboard')` / `roles.is_staff` column).

### E2. Missing Record-Level Authorization (Policies) for Instructors
- **Impact:** An `instructor` has `courses.manage` and `batches.manage`, which grants access to **all** courses, variants, modules, lessons, media, batches, and attendance — not just courses where `$course->instructor?->user_id === $user->id`.
- **Fix:** Introduce `CoursePolicy` and `BatchPolicy` (and `EnrollmentPolicy` / `SupportTicketPolicy`) so `instructor` users are scoped to courses linked to their `Instructor` record (`user_id`), while `super-admin` and `course-manager` retain full access.

### E3. Coarse Permission Grouping
- `orders.manage` currently grants access to **Orders**, **Manual Payment Approval**, **Refunds**, **Coupons**, and **Abandoned Carts** all together.
- `logs.view` currently grants access to **Database Backups** (download/delete full DB!).
- `content.manage` currently bundles **Site/Gateway/EPS Settings**, **Landing Builder**, **Blog/FAQs/Testimonials**, and **CRM Enquiries**.

### E4. Missing Form Request & Input Validation Gaps
- `AdminContentController@updateSettings` iterates over 30+ sensitive keys (including `eps_password`, `eps_hash_key`, `max_concurrent_playback`) without type/range validation.
- `AdminCommerceController@refundPayment` trusts `amount` >= 1 without checking `amount <= $payment->amount` in the controller/FormRequest.

---

## 3. Recommended Expanded Permission Matrix

Keep all 10 existing permission slugs intact (backward compatible) and add granular permissions for sensitive areas:

| Group | Permission Slug | Purpose |
|---|---|---|
| Dashboard | `admin.dashboard` | Access admin panel & dashboard |
| Academic | `courses.manage`, `batches.manage`, `instructors.manage`, `certificates.manage` | Curriculum, batches, trainers, certificates |
| People | `students.manage`, `roles.manage` | Student access/devices, RBAC matrix |
| CRM | `enquiries.manage`, `abandoned_carts.manage` | Leads, enquiries, abandoned cart recovery |
| Commerce | `orders.manage`, `refunds.process`, `coupons.manage` | Orders/EPS sync, refunds, promo codes |
| Content | `content.manage`, `settings.manage` | CMS/Landing Builder vs. sensitive site/gateway settings |
| Support | `support.manage` | Tickets & student replies |
| Analytics | `reports.view` | Reports & CSV exports |
| System | `logs.view`, `backups.manage` | Audit/playback logs vs. DB backup download/delete |
