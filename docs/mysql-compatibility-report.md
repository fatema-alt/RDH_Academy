# RDH Academy — MySQL Compatibility Report

**Audit Date:** 2026-12-27  
**Connection Status During Local Audit:** Local XAMPP MySQL (`127.0.0.1:3306`) was stopped (`ERROR 2002 (HY000)`), so live MySQL test execution was **not** run locally. All 65 PHPUnit tests and 20 migrations + rollback checks passed against SQLite. Below is the static MySQL 8.0 / MariaDB compatibility verification.

---

## 1. Configuration (`config/database.php`)
- Charset: `utf8mb4`, Collation: `utf8mb4_unicode_ci`, `strict => true` (`ONLY_FULL_GROUP_BY` enabled).

## 2. Migration & Schema Compatibility
- **20 Migrations Inspected:**
  - All foreign keys use `constrained()->cascadeOnDelete()` or `nullOnDelete()` with matching unsigned `bigInteger` types (`foreignId`).
  - JSON columns (`gallery`, `learning_outcomes`, `course_ids`, `criteria_scores`, `specializations`, `variables`, `answers`, `options`) are valid in MySQL 5.7.8+ / 8.0 and MariaDB 10.2.7+ (stored as `LONGTEXT` alias).
  - Unique constraints (`email`, `slug`, `code`, `order_number`, `transaction_reference`, `idempotency_key`, `application_number`, `from_path`) use standard string lengths (`<= 255` chars, safe for `utf8mb4` 767/3072-byte index limits).

## 3. Strict-Mode (`ONLY_FULL_GROUP_BY`) Query Audit
- `AdminAnalyticsService`:
  - `groupBy('day')` with `DATE(created_at) as day` — valid in MySQL 5.7+ / 8.0 & MariaDB.
  - `groupBy('categories.id', 'categories.name', 'categories.sort_order')` — all non-aggregated columns included.
  - `groupBy('status')`, `groupBy('gateway')`, `groupBy('source')` — all non-aggregated columns included.
- `AdminFinanceController`:
  - `groupBy('transaction_reference')`, `groupBy('gateway')`, `groupBy('order_items.title')` — all non-aggregated columns included.
- `AdminCommerceController`:
  - `groupBy('replied_by')` — valid.

## 4. Required Action Before Production Cutover
- Run `php artisan migrate --force`, `php artisan db:seed --force`, and `php artisan test` against a staging MySQL 8.0 / MariaDB database to confirm live MySQL execution.
