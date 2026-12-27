# RDH Academy — Payment Production Checklist

**Supported Payment Methods:** EPS (Sandbox/Live), bKash, Nagad, Rocket, Offline Cash/Bank.

---

## Verified Security & Workflow Controls
- [x] **No Client-Only Confirmation:** Browser redirects call server-to-server `EpsPaymentService::verifyTransaction()` (`CheckMerchantTransactionStatus`); manual callbacks verify HMAC-SHA256 signatures.
- [x] **Idempotency & Locking:** `PaymentVerificationService::verifyAndCompletePayment()` uses `DB::transaction` + `lockForUpdate()` and exits early if `status === 'paid'`.
- [x] **Automated EPS Recovery:** `StudentController::orders()` auto-syncs recent pending EPS payments; `payments:reconcile-eps` runs every 5 minutes via scheduler; Admin has `Sync EPS (Auto)`.
- [x] **Two-Step Refund Separation:** `payments.refund.initiate` creates `pending_approval`; `payments.refund.approve` processes refund, records `gateway_refund_reference`, and revokes course access. Self-approval blocked for non-Super Admins.
- [x] **Manual Gateway Refunds:** EPS/MFS refunds are explicitly marked as manual external payouts + reference recording (never faked as automated API refunds).
- [x] **Reconciliation & Duplicate Detection:** `AdminFinanceController@reconciliation` flags duplicate `transaction_reference` and payment-vs-order amount mismatches.
- [x] **Tests Verified:** `EpsPaymentGatewayTest` (6/6), `AdminFinanceUpgradeTest` (3/3), `AdminCouponTest` (2/2), `RdhAcademySpecificationTest` payment tests passed.

## Pre-Live Production Steps
- [ ] Configure live EPS credentials (`eps_mode=live`, `eps_username`, `eps_password`, `eps_hash_key`, `eps_merchant_id`, `eps_store_id`) in **Admin → Content & Settings**.
- [ ] Configure bKash / Nagad / Rocket merchant numbers in **Admin → Content & Settings**.
- [ ] Verify Hostinger cron runs `php artisan schedule:run` every minute for `payments:reconcile-eps`.
- [ ] Perform one low-value (`৳10`) live EPS test transaction and confirm auto-unlock + `CheckMerchantTransactionStatus` log in `storage/logs/laravel.log`.
