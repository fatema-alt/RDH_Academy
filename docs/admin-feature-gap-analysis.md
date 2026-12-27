# RDH Academy — Admin Feature Gap Analysis

**Classification Key:**
- **A** — Fully implemented
- **B** — Partially implemented
- **C** — Missing
- **D** — Implemented but requires improvement
- **E** — Security or architectural issue

---

## 1. Overview
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Executive KPI cards | **D** | `AdminDashboardController@index`; queries not cached or aggregated |
| 7-day Revenue & Enrollment trend chart | **D** | Runs 14 loop queries (`whereDate`) |
| Category & Order status breakdown | **D** | Category loop has N+1 query |
| Recent orders, tickets & audit feed | **A** | Implemented on `admin.dashboard` |
| Pending action alert badges in sidebar | **C** | Not present in `layouts/admin.blade.php` |

## 2. Academic Management
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Courses CRUD + SEO + Drive link | **A** | `AdminCourseController` (`index`, `create`, `store`, `edit`, `update`, `updateDriveLink`) |
| Course Variants (auto-generate & CRUD) | **A** | `storeVariant`, `generateVariants`, `updateVariant`, `destroyVariant` |
| Modules & Lessons CRUD + Drag Reorder | **A** | `storeModule`, `reorderModules`, `storeLesson`, `reorderLessons`, etc. |
| Lesson Resources (PDF/Links) | **A** | `storeResource`, `updateResource`, `destroyResource` |
| Categories & Course Types management | **C** | Seeded in `DatabaseSeeder`; no admin CRUD UI |
| Batches & Batch Schedules | **B** | `storeBatch`, `destroyBatch` exist; no edit UI or `BatchSchedule` CRUD UI |
| Batch Attendance tracking | **B** | `markAttendance` exists; no dedicated batch roster/attendance history view |
| Instructors / Trainers management | **C** | `Instructor` model/table exists; no admin CRUD UI to create/link trainers |
| Certificates management (issue/verify/revoke) | **C** | `Certificate` model/table exists; no admin listing or revocation UI |
| Instructor-scoped course/batch access | **E** | `Instructor` role has global `courses.manage`/`batches.manage` without ownership checks |

## 3. People Management
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Student list & search | **D** | `AdminCommerceController@students`; mixed into commerce controller |
| Student detail profile view | **C** | Only inline table rows; no dedicated student 360° profile page |
| Toggle student status / Delete student | **A** | `toggleStudentStatus`, `destroyStudent` (with staff-delete guard) |
| Enrollment access & expiry management | **D** | `updateEnrollment` works; no bulk enrollment or manual grant-access UI |
| Registered device & session revocation | **A** | `revokeDevice` integrated with `DeviceSecurityService` |
| Staff & Roles assignment | **B** | `staffRoles`, `assignRole` (single role only) |
| Role & Permission matrix editor | **C** | Cannot create custom roles or edit permissions per role |

## 4. CRM & Admissions
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Website Enquiries list & status update | **B** | Embedded inside `AdminContentController@index` (last 20 only, no pagination/search) |
| Abandoned Carts tracking & CSV export | **A** | `abandonedCarts`, `updateAbandonedCartStatus`, `destroyAbandonedCart`, `exportAbandonedCarts` |
| Free Session leads tracking | **B** | Tracked via `Enrollment` / `User`, no dedicated admissions/free-session funnel view |

## 5. Sales & Finance
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Orders list & payment details | **D** | `AdminCommerceController@orders`; lacks search/status/gateway filters |
| Automated EPS verification & sync | **A** | `EpsPaymentService::syncPendingPayment` + `syncEpsPayment` + cron |
| Manual bKash/Nagad/Rocket verification | **A** | `verifyManualPayment` via `PaymentVerificationService` |
| Refunds & access revocation | **D** | `refundPayment` works; UI sends hardcoded reason & full amount without confirmation modal |
| Financial / Payout summary | **C** | Basic total/month revenue on dashboard; no date-range finance ledger |

## 6. Marketing & Growth
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Coupons & Discounts CRUD | **A** | `AdminCommerceController@coupons` + `admin/coupons/index.blade.php` |
| Upgrade Alert banner & Promo Coupon | **A** | Configured in `AdminContentController@updateSettings` |
| Tracking Pixels (GTM, GA4, Meta, TikTok, Stape) | **A** | Configured in `AdminContentController@updateSettings` |
| Student Announcements / Broadcasts | **C** | `UserNotification` exists, but no admin UI to broadcast announcements |

## 7. Website & Content
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Landing Page Builder & Live Preview | **A** | `AdminLandingBuilderController` |
| Media Library | **B** | `AdminMediaController`; lacks search, filtering, and usage protection |
| Blog Posts | **B** | Create only (`storePost`); missing edit, unpublish, and delete |
| Testimonials & FAQs | **B** | Create only (`storeTestimonial`, `storeFaq`); missing edit, reorder, and delete |
| Static Pages (`Page` model) | **C** | `Page` model/table exists; no admin CRUD UI |
| Site & Gateway Settings | **D** | `updateSettings` accepts raw keys without per-field validation rules |

## 8. Communication & Support
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Support Tickets list & reply | **D** | `tickets`, `replyTicket` in `AdminCommerceController`; lacks filters/pagination search |
| Email / Notification templates or logs | **C** | No admin view for sent notifications or queued mail status |

## 9. Reports & Analytics
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Course revenue & batch attendance report | **D** | `AdminDashboardController@reports`; has N+1 queries and no date filter |
| Sales CSV export | **A** | `exportSalesCsv` with `AuditLog` |

## 10. System & Security
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Audit Logs, Playback Logs & IP Logs | **D** | `AdminDashboardController@logs`; lacks search/action/user filters |
| Database Backups (SQLite/SQL) | **D** | `AdminBackupController`; synchronous and gated by `logs.view` |
| System Health / Queue / Failed Jobs viewer | **C** | `failed_jobs` table exists; no admin visibility |

## 11. My Account
| Feature | Status | Notes / Existing Files |
|---|---|---|
| Admin Password Update | **A** | `AdminDashboardController@account`, `updatePassword` |
| Admin Profile (name/phone/avatar) | **C** | Only password change is exposed |
