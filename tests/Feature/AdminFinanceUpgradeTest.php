<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFinanceUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_offline_payment_recording_duplicate_protection_and_order_details(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        $this->actingAs($admin)->post(route('admin.finance.offline.store'), [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'gateway' => 'cash',
            'amount' => 3500,
            'transaction_reference' => 'CASH-2026-001',
            'notes' => 'Mirpur campus counter',
        ])->assertRedirect();

        $payment = Payment::where('transaction_reference', 'CASH-2026-001')->firstOrFail();
        $this->assertTrue($payment->is_offline);
        $this->assertSame('paid', $payment->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'order_id' => $payment->order_id,
            'status' => 'active',
        ]);

        // Duplicate transaction reference must be rejected
        $this->actingAs($admin)->post(route('admin.finance.offline.store'), [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'gateway' => 'cash',
            'amount' => 3500,
            'transaction_reference' => 'CASH-2026-001',
        ])->assertSessionHasErrors('payment');

        // Order details page renders student & breakdown
        $this->actingAs($admin)->get(route('admin.orders.show', $payment->order))
            ->assertOk()
            ->assertSee('CASH-2026-001')
            ->assertSee($student->email);
    }

    public function test_payment_reconciliation_refund_gateway_ref_and_financial_reports(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        $this->actingAs($admin)->post(route('admin.finance.offline.store'), [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'gateway' => 'bank_transfer',
            'amount' => 4000,
            'transaction_reference' => 'BANK-2026-777',
        ])->assertRedirect();

        $payment = Payment::where('transaction_reference', 'BANK-2026-777')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.finance.reconciliation'))->assertOk();
        $this->actingAs($admin)->post(route('admin.finance.reconcile', $payment), [
            'reconciliation_status' => 'matched',
            'reconciliation_notes' => 'Verified on bank statement',
        ])->assertRedirect();

        $this->assertSame('matched', $payment->fresh()->reconciliation_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.reconciled']);

        // Initiate and approve manual refund with gateway reference
        $this->actingAs($admin)->post(route('admin.payments.refund.initiate', $payment), [
            'amount' => 4000,
            'reason' => 'Batch cancelled',
        ])->assertRedirect();

        $refund = Refund::where('payment_id', $payment->id)->firstOrFail();
        $this->actingAs($admin)->post(route('admin.refunds.approve', $refund), [
            'gateway_refund_reference' => 'MFS-REFUND-991',
        ])->assertRedirect();

        $this->assertSame('processed', $refund->fresh()->status);
        $this->assertSame('MFS-REFUND-991', $refund->fresh()->gateway_refund_reference);
        $this->assertSame('manual', $refund->fresh()->refund_method);

        $this->actingAs($admin)->get(route('admin.finance.refunds'))
            ->assertOk()
            ->assertSee('MFS-REFUND-991');

        $this->actingAs($admin)->get(route('admin.finance.reports'))->assertOk();
    }

    public function test_course_restricted_coupon_only_applies_to_allowed_courses(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $courses = Course::take(2)->get();
        $allowedCourse = $courses[0];
        $otherCourse = $courses[1];

        Coupon::create([
            'code' => 'ONLYCOURSE1',
            'type' => 'fixed',
            'value' => 200,
            'min_order_amount' => 0,
            'course_ids' => [$allowedCourse->id],
            'is_active' => true,
        ]);

        // Cart with disallowed course -> rejected
        Cart::create(['user_id' => $student->id, 'course_id' => $otherCourse->id, 'quantity' => 1]);
        $this->actingAs($student)->post(route('cart.coupon.apply'), ['code' => 'ONLYCOURSE1'])
            ->assertSessionHasErrors('code');

        // Add allowed course -> accepted
        Cart::create(['user_id' => $student->id, 'course_id' => $allowedCourse->id, 'quantity' => 1]);
        $this->actingAs($student)->post(route('cart.coupon.apply'), ['code' => 'ONLYCOURSE1'])
            ->assertSessionHas('status');
    }
}
