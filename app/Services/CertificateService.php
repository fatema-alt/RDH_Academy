<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\UserNotification;
use Illuminate\Support\Str;

class CertificateService
{
    public function issueIfEligible(Enrollment $enrollment): ?Certificate
    {
        if (!$enrollment->isAccessible()) {
            return null;
        }

        if ($enrollment->completionPercentage() < 100) {
            return null;
        }

        $existing = Certificate::where('enrollment_id', $enrollment->id)->first();
        if ($existing) {
            return $existing;
        }

        $enrollment->update([
            'status' => 'completed',
            'completed_at' => $enrollment->completed_at ?? now(),
        ]);

        $code = 'RDH-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

        $certificate = Certificate::create([
            'certificate_code' => $code,
            'user_id' => $enrollment->user_id,
            'course_id' => $enrollment->course_id,
            'enrollment_id' => $enrollment->id,
            'issued_at' => now(),
            'status' => 'valid',
        ]);

        UserNotification::notifyUser(
            $enrollment->user_id,
            'Certificate Issued!',
            "Congratulations! Your certificate ({$code}) for {$enrollment->course->title} is ready.",
            'enrollment',
            route('certificates.verify', ['code' => $code])
        );

        AuditLog::record('certificate.issued', $certificate, [
            'code' => $code,
            'course_id' => $enrollment->course_id,
        ], $enrollment->user_id);

        $enrollment->loadMissing('user');
        if ($enrollment->user?->email) {
            app(CommunicationService::class)->sendTemplateOrFallback(
                $enrollment->user,
                'email',
                $enrollment->user->email,
                'certificate_issued',
                "Certificate Issued — {$enrollment->course->title}",
                "Congratulations {{name}},\n\nYour certificate ({$code}) for {$enrollment->course->title} has been issued. Verify it anytime at " . route('certificates.verify', ['code' => $code]),
                ['name' => $enrollment->user->name, 'certificate_code' => $code],
                $enrollment->user_id
            );
        }

        return $certificate;
    }
}
