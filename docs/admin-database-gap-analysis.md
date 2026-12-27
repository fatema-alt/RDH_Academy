# RDH Academy — Admin Database Gap Analysis

## 1. Existing Schema Coverage

The database currently has **15 migrations** defining **35+ tables** that already cover almost all core entities required for a complete Academy Management System:

- **RBAC & Auth:** `users`, `roles`, `permissions`, `role_user`, `permission_role`, `password_reset_tokens`, `sessions`.
- **Device & Playback Security:** `device_sessions`, `registered_devices`, `device_otps`, `active_playback_sessions`, `ip_change_logs`, `access_tokens`, `playback_logs`, `audit_logs`.
- **Academic:** `categories`, `course_types`, `instructors`, `courses`, `course_variants`, `course_modules`, `lessons`, `lesson_resources`, `lesson_progress`, `batches`, `batch_schedules`, `batch_students`, `attendances`, `certificates`.
- **Commerce & CRM:** `coupons`, `carts`, `abandoned_carts`, `orders`, `order_items`, `payments`, `refunds`, `enrollments`, `enquiries`, `support_tickets`, `user_notifications`.
- **CMS & System:** `pages`, `posts`, `testimonials`, `faqs`, `media`, `settings`, `cache`, `jobs`, `job_batches`, `failed_jobs`.

**Conclusion:** No major new core tables are needed. Nearly all missing admin features (Instructors, Categories, Batch Schedules, Certificates, Pages, Blog/FAQ/Testimonial editing, Role-Permission matrix, Student 360° view) can be built directly on existing tables.

---

## 2. Specific Schema Gaps & Index Improvements

| Area | Current State | Recommended Minimal Change | Priority |
|---|---|---|---|
| **Staff vs Student flag / Role lookup** | `User::isStaff()` hardcodes 4 role slugs | Add `is_staff` boolean on `roles` table (default `false`, `true` for staff roles) so custom roles work dynamically without code edits | High |
| **Batch Instructor assignment** | `courses.instructor_id` exists; `batches` has no `instructor_id` | Optional nullable `batches.instructor_id` (`nullOnDelete`) if different trainers teach different batches of the same course | Low (Optional) |
| **Enquiry follow-up tracking** | `enquiries` has `status`, `admin_notes` | Sufficient for CRM; optional `assigned_to` (`users.id` nullable) and `follow_up_at` timestamp if lead assignment is desired | Low |
| **Dashboard & Report indexes** | `orders.status`, `orders.created_at`, `enrollments.status`, `enrollments.created_at`, `payments.status` lack composite indexes | Add lightweight composite indexes (`orders(status, created_at)`, `enrollments(status, created_at)`, `payments(status, gateway)`) for fast dashboard/report aggregations | Medium |
| **Support Tickets** | `support_tickets` has `replied_by`, `replied_at`, `status` | Sufficient; optional `assigned_to` if multi-agent ticket routing is added later | Low |

---

## 3. Tables Explicitly NOT Needed

Do **not** create duplicate tables for:
- Students (use `users` + `student` role)
- Trainers (use `instructors` linked to `users.id`)
- Invoices/Receipts (use `orders` + `order_items` + `payments`)
- Announcements (use `user_notifications` for per-user delivery)
- Activity logs (use `audit_logs`)
