<?php

namespace App\Services;

use App\Models\AbandonedCart;
use App\Models\Admission;
use App\Models\AuditLog;
use App\Models\BatchStudent;
use App\Models\Course;
use App\Models\CrmLead;
use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CrmService
{
    public function findDuplicateOpenLead(?string $email, ?string $phone): ?CrmLead
    {
        $email = $email ? strtolower(trim($email)) : null;
        $cleanPhone = $phone ? preg_replace('/[^0-9+]/', '', $phone) : null;

        if (!$email && !$cleanPhone) {
            return null;
        }

        return CrmLead::whereNotIn('status', ['converted', 'lost'])
            ->where(function ($q) use ($email, $phone, $cleanPhone) {
                if ($email) {
                    $q->orWhere('email', $email);
                }
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
                if ($cleanPhone && $cleanPhone !== $phone) {
                    $q->orWhere('phone', $cleanPhone);
                }
            })
            ->latest('id')
            ->first();
    }

    public function captureFromEnquiry(Enquiry $enquiry): CrmLead
    {
        $existing = CrmLead::where('source_type', Enquiry::class)
            ->where('source_id', $enquiry->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $dup = $this->findDuplicateOpenLead($enquiry->email, $enquiry->phone);
        if ($dup) {
            $dup->update([
                'notes' => trim(($dup->notes ? $dup->notes . "\n" : '') . "[Website Enquiry #{$enquiry->id}] {$enquiry->subject}: {$enquiry->message}"),
            ]);
            return $dup;
        }

        return CrmLead::create([
            'name' => $enquiry->name,
            'email' => strtolower(trim($enquiry->email)),
            'phone' => $enquiry->phone,
            'source' => 'website_enquiry',
            'source_type' => Enquiry::class,
            'source_id' => $enquiry->id,
            'status' => $enquiry->status === 'contacted' ? 'contacted' : ($enquiry->status === 'closed' ? 'lost' : 'new'),
            'notes' => trim(($enquiry->subject ? $enquiry->subject . ': ' : '') . $enquiry->message),
        ]);
    }

    public function captureFromAbandonedCart(AbandonedCart $cart): ?CrmLead
    {
        if (empty($cart->student_email) && empty($cart->student_phone)) {
            return null;
        }

        $existing = CrmLead::where('source_type', AbandonedCart::class)
            ->where('source_id', $cart->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $dup = $this->findDuplicateOpenLead($cart->student_email, $cart->student_phone);
        if ($dup) {
            return $dup;
        }

        $firstCourseId = collect($cart->cart_items ?? [])->pluck('course_id')->filter()->first();

        return CrmLead::create([
            'name' => $cart->student_name ?: 'Checkout Visitor',
            'email' => $cart->student_email ? strtolower(trim($cart->student_email)) : null,
            'phone' => $cart->student_phone,
            'course_id' => $firstCourseId,
            'source' => 'abandoned_cart',
            'source_type' => AbandonedCart::class,
            'source_id' => $cart->id,
            'status' => $cart->status === 'recovered' ? 'converted' : ($cart->status === 'contacted' ? 'contacted' : 'new'),
            'notes' => "Abandoned checkout total: {$cart->cart_total}" . ($cart->coupon_code ? " (Coupon: {$cart->coupon_code})" : ''),
        ]);
    }

    public function captureFromFreeSession(User $user, Course $course): CrmLead
    {
        $existing = CrmLead::where('source', 'free_session')
            ->where(function ($q) use ($user) {
                $q->where('email', $user->email);
                if ($user->phone) {
                    $q->orWhere('phone', $user->phone);
                }
            })
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return CrmLead::create([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'whatsapp' => $user->whatsapp,
            'course_id' => $course->id,
            'source' => 'free_session',
            'source_type' => User::class,
            'source_id' => $user->id,
            'status' => 'interested',
            'notes' => 'Registered for Free Career Session.',
        ]);
    }

    public function convertLead(
        CrmLead $lead,
        int $courseId,
        ?int $batchId,
        string $paymentStatus,
        User $actor,
        ?string $notes = null
    ): Admission {
        return DB::transaction(function () use ($lead, $courseId, $batchId, $paymentStatus, $actor, $notes) {
            $lockedLead = CrmLead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            if ($lockedLead->status === 'converted' && $lockedLead->admission) {
                return $lockedLead->admission;
            }

            // 1. Check for existing user by email or phone (no duplicate identities)
            $cleanPhone = $lockedLead->phone ? preg_replace('/[^0-9+]/', '', $lockedLead->phone) : null;
            $user = null;

            if ($lockedLead->email) {
                $user = User::where('email', strtolower(trim($lockedLead->email)))->first();
            }
            if (!$user && $lockedLead->phone) {
                $user = User::where('phone', $lockedLead->phone)
                    ->when($cleanPhone, fn ($q) => $q->orWhere('phone', $cleanPhone))
                    ->first();
            }

            // 2. Create account only if necessary
            if (!$user) {
                $email = $lockedLead->email ?: ('lead.' . ($cleanPhone ?: Str::lower(Str::random(6))) . '@rdhacademy.local');
                $user = User::create([
                    'name' => $lockedLead->name,
                    'email' => $email,
                    'phone' => $lockedLead->phone,
                    'whatsapp' => $lockedLead->whatsapp,
                    'password' => Hash::make('RDH-' . Str::random(10)),
                    'status' => 'active',
                ]);
                if ($studentRole = Role::where('slug', 'student')->first()) {
                    $user->roles()->syncWithoutDetaching([$studentRole->id]);
                }
            }

            // 3. Avoid duplicate enrollments
            $enrollment = Enrollment::where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->first();

            if (!$enrollment) {
                $enrollment = Enrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $courseId,
                    'batch_id' => $batchId,
                    'status' => in_array($paymentStatus, ['paid', 'waived'], true) ? 'active' : 'pending',
                    'enrolled_at' => now(),
                ]);
            } elseif ($batchId && !$enrollment->batch_id) {
                $enrollment->update(['batch_id' => $batchId]);
            }

            if ($batchId) {
                BatchStudent::firstOrCreate(
                    ['batch_id' => $batchId, 'user_id' => $user->id],
                    ['enrollment_id' => $enrollment->id, 'joined_at' => now(), 'status' => 'active']
                );
            }

            // 4. Create Admission application
            $isConfirmed = in_array($paymentStatus, ['paid', 'waived'], true);
            $admission = Admission::create([
                'application_number' => 'ADM-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'crm_lead_id' => $lockedLead->id,
                'user_id' => $user->id,
                'course_id' => $courseId,
                'batch_id' => $batchId,
                'enrollment_id' => $enrollment->id,
                'admission_status' => $isConfirmed ? 'confirmed' : 'pending',
                'payment_status' => $paymentStatus,
                'processed_by' => $actor->id,
                'confirmed_at' => $isConfirmed ? now() : null,
                'notes' => $notes,
            ]);

            // 5. Record conversion on lead
            $lockedLead->update([
                'course_id' => $courseId,
                'status' => 'converted',
                'converted_user_id' => $user->id,
                'converted_enrollment_id' => $enrollment->id,
                'converted_at' => now(),
            ]);

            AuditLog::record('crm_lead.converted', $lockedLead, [
                'admission_number' => $admission->application_number,
                'user_id' => $user->id,
                'course_id' => $courseId,
            ], $actor->id);

            // 6. Notify assigned officer (if different from actor)
            if ($lockedLead->assigned_to && $lockedLead->assigned_to !== $actor->id) {
                UserNotification::notifyUser(
                    $lockedLead->assigned_to,
                    'Lead Converted to Admission',
                    "Lead {$lockedLead->name} converted ({$admission->application_number}).",
                    'info',
                    route('admin.crm.admissions')
                );
            }

            return $admission;
        });
    }
}
