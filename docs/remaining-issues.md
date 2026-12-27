# RDH Academy — Remaining Issues & Deferred Items

**Audit Date:** 2026-12-27  
**Critical Security or Functional Blockers:** **None (0)**

---

## Non-Blocking Notes & Future Enhancements

1. **External SMS & WhatsApp Provider Payloads (`DispatchCommunicationJob.php`):**
   - Consent checks (`whatsapp_opt_in`, `sms_opt_in`) and missing-credential guards (`skipped_no_provider`, `skipped_no_consent`) are active and tested.
   - When an authorized SMS or WhatsApp Business API vendor (e.g., SSL Wireless, Twilio, Meta Cloud API) is selected, add its HTTP client call inside `DispatchCommunicationJob::handle()`.
2. **Student-Facing Assignment & Timed Exam Portal Views:**
   - Admin/Trainer assignment creation, submission recording, grading, exam question banks, and MCQ auto-scoring are implemented in `/admin/assessments`. Adding self-service student submission/exam-taking pages under `/student/*` can be done as a future student-portal enhancement.
3. **Production Seeding on First Deploy:**
   - After merging to `main` and running `php artisan migrate --force`, run `php artisan db:seed --force` once so the new granular permissions and roles are populated in the production database.
4. **URL Redirect Middleware Hook:**
   - `url_redirects` CRUD is implemented in `/admin/pages-seo`; if 301/302 redirects should also execute automatically on public 404s/requests, add a lightweight fallback/middleware check in a follow-up.
