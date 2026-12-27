# RDH Academy — Admin Upgrade Migration Roadmap

**Principle:** Incremental, zero-regression upgrades on a dedicated feature branch. Preserve all existing route names, public pages, EPS/MFS payments, and video/device security.

---

## Phase 1: Technical Audit *(Current Phase — Complete)*
- **Deliverables:** `docs/admin-architecture-audit.md`, `docs/admin-feature-gap-analysis.md`, `docs/admin-database-gap-analysis.md`, `docs/admin-permission-gap-analysis.md`, `docs/admin-migration-roadmap.md`.

---

## Phase 2: Navigation Config, Expandable Sidebar & RBAC Hardening
- **Goal:** Replace hardcoded sidebar with config-driven expandable sidebar; fix `User::isStaff()`, add `is_staff` on `roles`, add granular permissions & Role/Permission matrix editor, and add Policies for instructor scoping.
- **Files to Modify:**
  - `app/Models/User.php`, `app/Models/Role.php`
  - `app/Http/Middleware/EnsureStaffPermission.php`
  - `resources/views/layouts/admin.blade.php` (expandable section groups + badge counts)
  - `resources/views/admin/roles/index.blade.php`
  - `database/seeders/DatabaseSeeder.php`
  - `routes/web.php`
- **New Files:**
  - `config/admin_navigation.php`
  - `database/migrations/2026_12_27_000001_add_is_staff_to_roles_and_indexes.php`
  - `app/Policies/CoursePolicy.php`, `app/Policies/BatchPolicy.php`
  - `app/Http/Controllers/Admin/AdminRoleController.php`
  - `tests/Feature/AdminRbacAndPolicyTest.php`

---

## Phase 3: Decompose `AdminCommerceController` & Harden Financial/Student Workflows
- **Goal:** Split the 445-line `AdminCommerceController` into focused controllers (preserving all route names), add Form Requests, add Student 360° profile view, order filters, and safe refund confirmation/validation.
- **Files to Modify:**
  - `routes/web.php` (point existing route names to new controllers)
  - `app/Http/Controllers/Admin/AdminCommerceController.php` (slim down to Orders/Payments or deprecate cleanly)
  - `resources/views/admin/orders/index.blade.php`
  - `resources/views/admin/students/index.blade.php`
- **New Files:**
  - `app/Http/Controllers/Admin/AdminOrderController.php`
  - `app/Http/Controllers/Admin/AdminStudentController.php`
  - `app/Http/Controllers/Admin/AdminCouponController.php`
  - `app/Http/Controllers/Admin/AdminAbandonedCartController.php`
  - `app/Http/Controllers/Admin/AdminTicketController.php`
  - `app/Http/Requests/Admin/RefundPaymentRequest.php`, `CouponRequest.php`
  - `resources/views/admin/students/show.blade.php`
  - `tests/Feature/AdminOrderAndRefundTest.php`

---

## Phase 4: Academic Management Completion
- **Goal:** Add admin CRUD for Instructors, Categories, Batch Schedules, Certificates (issue/revoke), and a dedicated Batch Attendance view.
- **Files to Modify:**
  - `routes/web.php`, `config/admin_navigation.php`
  - `app/Http/Controllers/Admin/AdminCourseController.php` (extract batch/academic controllers)
- **New Files:**
  - `app/Http/Controllers/Admin/AdminInstructorController.php`
  - `app/Http/Controllers/Admin/AdminCategoryController.php`
  - `app/Http/Controllers/Admin/AdminBatchController.php`
  - `app/Http/Controllers/Admin/AdminCertificateController.php`
  - `resources/views/admin/instructors/index.blade.php`
  - `resources/views/admin/categories/index.blade.php`
  - `resources/views/admin/batches/index.blade.php`, `show.blade.php`
  - `resources/views/admin/certificates/index.blade.php`
  - `tests/Feature/AdminAcademicManagementTest.php`

---

## Phase 5: Website, CMS, CRM & Communication Completion
- **Goal:** Add full edit/delete for Blog Posts, Testimonials, FAQs, and Static Pages (`Page`); dedicated CRM Enquiries page; Media search/usage guard; validated Settings FormRequest; and Student Broadcast Notifications.
- **Files to Modify:**
  - `app/Http/Controllers/Admin/AdminContentController.php`
  - `app/Http/Controllers/Admin/AdminMediaController.php`
  - `resources/views/admin/content/index.blade.php`, `resources/views/admin/media/index.blade.php`
  - `routes/web.php`, `config/admin_navigation.php`
- **New Files:**
  - `app/Http/Controllers/Admin/AdminEnquiryController.php`
  - `app/Http/Controllers/Admin/AdminPageController.php`
  - `app/Http/Controllers/Admin/AdminAnnouncementController.php`
  - `app/Http/Requests/Admin/UpdateSettingsRequest.php`
  - `app/Jobs/SendBroadcastNotificationJob.php`
  - `resources/views/admin/enquiries/index.blade.php`, `pages/index.blade.php`, `announcements/index.blade.php`

---

## Phase 6: Dashboard Performance, Analytics, System Health & Account
- **Goal:** Optimize `AdminDashboardController` (eliminate N+1 and loop queries with SQL aggregation + caching), add date-range filters to Reports, add filterable Audit/Playback/IP logs, and add Admin Profile editing.
- **Files to Modify:**
  - `app/Http/Controllers/Admin/AdminDashboardController.php`
  - `app/Http/Controllers/Admin/AdminBackupController.php` (`backups.manage` permission)
  - `resources/views/admin/dashboard.blade.php`, `reports.blade.php`, `logs.blade.php`, `account.blade.php`
- **New Files:**
  - `app/Services/AdminAnalyticsService.php`
  - `tests/Feature/AdminAnalyticsAndLogsTest.php`
