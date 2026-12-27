# RDH Academy — Admin Architecture Audit

**Audit Date:** 2026-12-26  
**Scope:** Read-only technical audit of existing routes, controllers, views, models, middleware, services, queues, and deployment configuration.

---

## 1. Executive Summary

RDH Academy is a **Laravel 12 / PHP 8.2+ / Blade / Tailwind CSS 4 / Vite 7** modular monolith with a solid core domain (courses, variants, modules/lessons, batches, EPS & manual MFS payments, tokenized video streaming, device security, and RBAC). However, the `/admin` layer has grown organically into a small set of overloaded controllers and flat Blade templates that lack policies, Form Requests, queued jobs, and expandable navigation.

---

## 2. Routing & Middleware Architecture (`routes/web.php`, `bootstrap/app.php`)

- **Entry Guard:** All `/admin` routes sit inside `Route::middleware(['auth', 'staff:admin.dashboard'])->prefix('admin')->name('admin.')`.
- **Middleware (`EnsureStaffPermission`):** Checks `$user->isStaff()` and `$user->hasPermission($permission)`.
- **Sub-groups:**
  - `staff:courses.manage` — Courses, variants, modules, lessons, resources, media library.
  - `staff:batches.manage` — Course batches & attendance.
  - `staff:orders.manage` — Orders, manual payment verify, EPS sync, refunds, coupons, abandoned carts.
  - `staff:students.manage` — Students, device revocation, enrollment updates.
  - `staff:support.manage` — Support tickets.
  - `staff:content.manage` — Blog posts, testimonials, FAQs, enquiries, settings, landing builder.
  - `staff:roles.manage` — Staff role assignment.
  - `staff:reports.view` — Reports & sales CSV export.
  - `staff:logs.view` — Audit logs, playback logs, IP change logs, and database backups.
- **Architectural Gaps:**
  - No `app/Policies/` directory exists; authorization is purely route-level permission strings.
  - No `app/Http/Requests/` directory exists; all validation is inline inside controllers.
  - `admin.backups.*` is piggybacking on `staff:logs.view` instead of a dedicated permission.

---

## 3. Admin Controllers Inventory

| Controller | Lines | Responsibilities | Assessment |
|---|---|---|---|
| `AdminDashboardController` | 179 | Dashboard KPIs/charts, Reports, Sales CSV export, Logs viewer, Admin account/password | **D** — Dashboard & reports contain heavy N+1 / loop queries |
| `AdminCommerceController` | 445 | **6 unrelated domains:** Orders/Payments, Students/Devices/Enrollments, Support Tickets, Roles/Staff, Abandoned Carts, Coupons | **E** — God controller; must be split into domain controllers |
| `AdminCourseController` | 635+ | Courses, Variants, Modules, Lessons, Resources, Drive links, Batches, Attendance | **D** — Oversized; lacks instructor ownership scoping & Form Requests |
| `AdminContentController` | 112 | Blog Posts, Testimonials, FAQs, Enquiries, Site/Gateway/Security Settings | **D** — Missing edit/delete for posts, testimonials, FAQs; settings validation is unvalidated key-copy |
| `AdminLandingBuilderController` | 160+ | Homepage & About section builder, live preview, media upload, reset | **A/D** — Functional; tightly coupled to `Setting` JSON blobs |
| `AdminMediaController` | 67 | Upload, list, delete cover/general images | **B** — No search, folder/collection filter, or usage check before delete |
| `AdminBackupController` | 201 | SQLite/SQL backup generation, download, delete | **B/D** — Synchronous dump generation; no `backups.manage` permission |

---

## 4. Admin Layout & Navigation (`resources/views/layouts/admin.blade.php`)

- **Current State:** Uses an inline `$navGroups` PHP array inside the Blade file with 5 static groups (15 links) rendered in both desktop `<aside>` and `#admin-mobile-nav`.
- **Limitations:**
  - Hardcoded in the view rather than driven by a dedicated navigation config/registry.
  - Not expandable/collapsible (cannot expand sub-items or collapse sections to match the 11-domain scope).
  - No active-group auto-expansion or badge counts (e.g., pending orders, open tickets, new enquiries).

---

## 5. Dashboard & Reports Performance Analysis (`AdminDashboardController`)

- **`index()` executes ~30+ queries per request:**
  - 10 separate scalar queries for `$stats`.
  - **14 queries inside a 7-day `for` loop** (`Order::whereDate` + `Enrollment::whereDate` × 7).
  - **N+1 query** in `$categoryChart` (`Category::get()->map()` running `Enrollment::whereHas()` per category).
  - 4 separate `Order::where('status', ...)->count()` queries instead of a single `GROUP BY status`.
- **`reports()` executes N+1 queries:** Loads all `Course` records, then queries `$course->enrollments()->whereHas('order', ...)->with('order')->get()` and `completed` count inside `.map()` for every course.
- **Recommendation:** Replace with single aggregated SQL queries (`GROUP BY` date/status/category) and short-TTL caching (`Cache::remember`) invalidated on order/enrollment changes.

---

## 6. Payments, Video Security, Queues & Deployment

- **Payments (`EpsPaymentService`, `PaymentVerificationService`):**
  - `PaymentVerificationService` uses `DB::transaction`, `lockForUpdate()`, idempotency (`status === 'paid'`), and `AuditLog::record`.
  - `EpsPaymentService` now supports automated `syncPendingPayment`, retries, and scheduled `payments:reconcile-eps`.
  - **Gap:** Manual refund UI in `admin/orders/index.blade.php` submits hardcoded `reason="Admin refund"` and full amount without confirmation modal or partial-refund controls.
- **Video & Device Security (`VideoSecurityService`, `DeviceSecurityService`, `SessionSecurityService`):**
  - Tokenized streaming, single/configurable concurrent playback enforcement, registered device limits, and IP change logging are well-implemented and must be preserved untouched.
- **Queues & Scheduling (`config/queue.php`, `routes/console.php`):**
  - `QUEUE_CONNECTION` defaults to `database` (`jobs` table exists), but **no `app/Jobs/` classes exist** — emails, bulk notifications, exports, and backups run synchronously.
  - `routes/console.php` schedules `payments:reconcile-eps` every 5 minutes.
- **Deployment (`.github/workflows/deploy.yml`, `deploy.sh`):**
  - Hostinger SSH deploy on push to `main`: `git pull`, `composer install`, `php artisan migrate --force`, `optimize:clear`, `config/route/view:cache`. Note: `npm run build` is **not** run on Hostinger, so `public/build` must remain committed when CSS/JS changes.
