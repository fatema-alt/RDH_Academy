<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\BatchStudent;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

class PaymentVerificationService
{
    public function verifyAndCompletePayment(
        Payment $payment,
        string $gatewayStatus,
        array $payload = [],
        ?User $verifiedBy = null
    ): Payment {
        return DB::transaction(function () use ($payment, $gatewayStatus, $payload, $verifiedBy) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Idempotency control: if already paid, do not re-process or create duplicate enrollments
            if ($lockedPayment->status === 'paid') {
                return $lockedPayment;
            }

            $order = Order::with('items.course', 'items.variant')->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            if ($gatewayStatus !== 'paid') {
                $lockedPayment->update([
                    'status' => $gatewayStatus,
                    'gateway_payload' => array_merge($lockedPayment->gateway_payload ?? [], $payload),
                ]);
                $order->update(['status' => $gatewayStatus]);

                AuditLog::record('payment.' . $gatewayStatus, $lockedPayment, [
                    'order_number' => $order->order_number,
                    'gateway' => $lockedPayment->gateway,
                ], $verifiedBy?->id ?? $order->user_id);

                return $lockedPayment;
            }

            // Verify amount matches order total
            if ((float) $lockedPayment->amount < (float) $order->total_amount) {
                $lockedPayment->update([
                    'status' => 'failed',
                    'gateway_payload' => array_merge($lockedPayment->gateway_payload ?? [], ['error' => 'Amount mismatch']),
                ]);
                $order->update(['status' => 'failed']);
                return $lockedPayment;
            }

            $lockedPayment->update([
                'status' => 'paid',
                'gateway_payload' => array_merge($lockedPayment->gateway_payload ?? [], $payload),
                'verified_at' => now(),
                'verified_by' => $verifiedBy?->id,
            ]);

            $order->update(['status' => 'paid']);

            if ($order->coupon) {
                $order->coupon->increment('used_count');
            }

            foreach ($order->items as $item) {
                $durationDays = $item->variant?->access_duration_days ?? $item->course?->access_duration_days;
                $expiresAt = $durationDays ? now()->addDays($durationDays) : null;

                $enrollment = Enrollment::updateOrCreate(
                    ['user_id' => $order->user_id, 'course_id' => $item->course_id],
                    [
                        'course_variant_id' => $item->course_variant_id,
                        'order_id' => $order->id,
                        'batch_id' => $item->batch_id,
                        'status' => 'active',
                        'enrolled_at' => now(),
                        'expires_at' => $expiresAt,
                        'revoked_reason' => null,
                    ]
                );

                if ($item->batch_id) {
                    BatchStudent::updateOrCreate(
                        ['batch_id' => $item->batch_id, 'user_id' => $order->user_id],
                        ['enrollment_id' => $enrollment->id, 'joined_at' => now(), 'status' => 'active']
                    );
                }
            }

            UserNotification::notifyUser(
                $order->user_id,
                'Enrollment Confirmed',
                "Your payment for Order {$order->order_number} has been verified. Your courses are now unlocked!",
                'enrollment',
                route('student.courses')
            );

            AuditLog::record('payment.verified', $lockedPayment, [
                'order_number' => $order->order_number,
                'amount' => $lockedPayment->amount,
                'gateway' => $lockedPayment->gateway,
            ], $verifiedBy?->id ?? $order->user_id);

            return $lockedPayment;
        });
    }

    public function refundPayment(Payment $payment, float $amount, string $reason, User $admin): Refund
    {
        return DB::transaction(function () use ($payment, $amount, $reason, $admin) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();

            $refund = Refund::create([
                'payment_id' => $lockedPayment->id,
                'order_id' => $order->id,
                'amount' => $amount,
                'reason' => $reason,
                'status' => 'processed',
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            $lockedPayment->update(['status' => 'refunded']);
            $order->update(['status' => 'refunded']);

            Enrollment::where('order_id', $order->id)->update([
                'status' => 'revoked',
                'revoked_reason' => 'Order refunded: ' . $reason,
            ]);

            UserNotification::notifyUser(
                $order->user_id,
                'Order Refunded & Access Revoked',
                "Order {$order->order_number} has been refunded. Associated course access has been revoked.",
                'payment',
                route('student.orders')
            );

            AuditLog::record('payment.refunded', $refund, [
                'order_number' => $order->order_number,
                'amount' => $amount,
                'reason' => $reason,
            ], $admin->id);

            return $refund;
        });
    }
}
