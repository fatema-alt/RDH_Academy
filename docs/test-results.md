# RDH Academy — Automated Test & Build Results

**Execution Date:** 2026-12-27  
**Branch:** `feature/admin-rbac-upgrade`

---

## 1. PHPUnit Test Suite (`php artisan test`)
- **Result:** **65 passed (534 assertions), 0 failures**
- **Duration:** 9.52s

### Suites Executed
| Test File | Tests | Status |
|---|---|---|
| `Unit\ExampleTest` | 1 | PASS |
| `Feature\AbandonedCartTest` | 2 | PASS |
| `Feature\AdminAcademicAndPeopleTest` | 4 | PASS |
| `Feature\AdminAnalyticsAndSystemTest` | 3 | PASS |
| `Feature\AdminCouponTest` | 2 | PASS |
| `Feature\AdminCrmAndAdmissionsTest` | 3 | PASS |
| `Feature\AdminFinanceUpgradeTest` | 3 | PASS |
| `Feature\AdminMarketingSeoCommSupportTest` | 4 | PASS |
| `Feature\AdminRbacUpgradeTest` | 4 | PASS |
| `Feature\DataLayerSpecificationTest` | 5 | PASS |
| `Feature\DeviceSecurityAndIpPolicyTest` | 3 | PASS |
| `Feature\EpsPaymentGatewayTest` | 6 | PASS |
| `Feature\ExampleTest` | 1 | PASS |
| `Feature\FinalSecurityAndQaAuditTest` | 2 | PASS |
| `Feature\LandingBuilderPreviewTest` | 2 | PASS |
| `Feature\LessonDriveLinkTest` | 2 | PASS |
| `Feature\LocaleSwitcherTest` | 2 | PASS |
| `Feature\LoginSecurityTest` | 4 | PASS |
| `Feature\RdhAcademySpecificationTest` | 12 | PASS |

## 2. Database Migration & Rollback Verification
- Executed `php artisan migrate:fresh --seed --force` on isolated SQLite DB: **20 migrations + seeder passed**.
- Executed `php artisan migrate:rollback --step=4 --force` followed by `php artisan migrate --force`: **Passed cleanly**.

## 3. Frontend Asset Build (`npm run build`)
- **Vite v7.3.8:** 62 modules transformed, built in **766ms**.
- **Manifest:** `public/build/manifest.json` (`app-B9v7TWrN.css`, `app-BH7j7Hsm.js`).
