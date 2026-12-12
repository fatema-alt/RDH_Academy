<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserNotification;

class UpgradeAlertService
{
    public function getAlertForUser(User $user): ?array
    {
        if (Setting::getValue('upgrade_alert_enabled', '1') !== '1') {
            return null;
        }

        $enrollments = Enrollment::with('course')
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'completed'])
            ->get();

        // Do not show upgrade alert if student already owns a paid course
        $hasPaidCourse = $enrollments->contains(fn (Enrollment $e) => $e->course && $e->course->effectivePrice() > 0);
        if ($hasPaidCourse) {
            return null;
        }

        $freeEnrollment = $enrollments->first(fn (Enrollment $e) => $e->course && $e->course->effectivePrice() <= 0);
        if (!$freeEnrollment) {
            return null;
        }

        $afterDays = max(0, (int) Setting::getValue('upgrade_alert_after_days', '0'));
        $triggerAt = ($freeEnrollment->enrolled_at ?? $freeEnrollment->created_at)->copy()->addDays($afterDays);
        if (now()->lt($triggerAt)) {
            return null;
        }

        $daysRemaining = $freeEnrollment->expires_at
            ? max(0, (int) now()->diffInDays($freeEnrollment->expires_at, false))
            : null;

        $title = Setting::getValue(
            'upgrade_alert_title',
            'Ready to Go Pro? Unlock Full RDH Certification Courses!'
        );
        $message = Setting::getValue(
            'upgrade_alert_message',
            'You are currently on Free Session access. Upgrade to a Pro paid course to unlock full HD practical modules, downloadable guides, and your verifiable RDH certificate.'
        );
        $couponCode = Setting::getValue('upgrade_alert_coupon', 'RDH10');

        // Send a one-time notification in the student's inbox if not already sent
        $alreadyNotified = UserNotification::where('user_id', $user->id)
            ->where('type', 'upgrade')
            ->exists();

        if (!$alreadyNotified) {
            UserNotification::notifyUser(
                $user->id,
                $title,
                $message . ($couponCode ? " Use coupon code {$couponCode} at checkout." : ''),
                'upgrade',
                route('courses.index')
            );
        }

        $recommendedCourses = Course::published()
            ->where('regular_price', '>', 0)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        return [
            'enrollment' => $freeEnrollment,
            'days_remaining' => $daysRemaining,
            'title' => $title,
            'message' => $message,
            'coupon_code' => $couponCode,
            'recommended_courses' => $recommendedCourses,
        ];
    }
}
