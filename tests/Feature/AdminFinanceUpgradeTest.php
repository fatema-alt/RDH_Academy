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

    public function test_admin_can_toggle_all_payment_methods_and_checkout_enforces_enabled_methods(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        // Student cannot access payment settings
        $this->actingAs($student)->get(route('admin.finance.payment-settings'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.finance.payment-settings.update'), [])->assertForbidden();

        // Admin views dedicated payment settings page
        $this->actingAs($admin)->get(route('admin.finance.payment-settings'))
            ->assertOk()
            ->assertSee('EPS Online Payment Gateway')
            ->assertSee('Manual Mobile Banking')
            ->assertSee('Admin Offline Payment Recording');

        // Disable bKash, Rocket, and Offline Cash while keeping Nagad enabled
        $this->actingAs($admin)->post(route('admin.finance.payment-settings.update'), [
            'eps_enabled' => '0',
            'eps_mode' => 'sandbox',
            'bkash_enabled' => '0',
            'bkash_number' => '01700000001',
            'nagad_enabled' => '1',
            'nagad_number' => '01800000002',
            'rocket_enabled' => '0',
            'rocket_number' => '01900000003',
            'offline_cash_enabled' => '0',
            'offline_bank_enabled' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['action' => 'finance.payment_settings.updated']);

        // Offline cash recording is now rejected when disabled
        $this->actingAs($admin)->post(route('admin.finance.offline.store'), [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'gateway' => 'cash',
            'amount' => 1500,
            'transaction_reference' => 'CASH-DISABLED-01',
        ])->assertSessionHasErrors('payment');

        // Checkout page hides disabled methods and keeps Nagad visible
        Cart::create(['user_id' => $student->id, 'course_id' => $course->id, 'quantity' => 1]);
        $this->actingAs($student)->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Nagad')
            ->assertDontSee('value="bkash"', false)
            ->assertDontSee('value="rocket"', false);

        // Submitting disabled bKash at checkout fails validation
        $this->actingAs($student)->post(route('checkout.process'), [
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'payment_method' => 'bkash',
            'sender_number' => '01711112222',
            'transaction_reference' => 'TRX-DISABLED-01',
            'terms' => '1',
        ])->assertSessionHasErrors('payment_method');
    }

    public function test_admin_can_flexibly_change_order_payment_status(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        $order = Order::create([
            'order_number' => 'RDH-FLEX-001',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'subtotal' => 5000,
            'discount_amount' => 0,
            'total_amount' => 5000,
            'payment_method' => 'bkash',
            'status' => 'pending',
        ]);
        $order->items()->create([
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => 5000,
            'quantity' => 1,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'bkash',
            'transaction_reference' => 'FLEX-TRX-001',
            'idempotency_key' => 'flex-key-001',
            'amount' => 5000,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        // Student cannot change status
        $this->actingAs($student)
            ->post(route('admin.orders.status', $order), ['status' => 'paid'])
            ->assertForbidden();

        // Admin marks pending -> paid (unlocks enrollment)
        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['status' => 'paid'])
            ->assertRedirect();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
        ]);

        // Admin changes paid -> cancelled (revokes enrollment)
        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('cancelled', $payment->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'revoked',
        ]);

        // Admin can switch back cancelled -> paid (re-activates enrollment)
        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['status' => 'paid'])
            ->assertRedirect();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_delete_orders_payments_and_refunds(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::firstOrFail();

        $order = Order::create([
            'order_number' => 'RDH-DEL-001',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'subtotal' => 2000,
            'discount_amount' => 0,
            'total_amount' => 2000,
            'payment_method' => 'bkash',
            'status' => 'paid',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'bkash',
            'transaction_reference' => 'DEL-TRX-001',
            'idempotency_key' => 'del-key-001',
            'amount' => 2000,
            'currency' => 'BDT',
            'status' => 'paid',
        ]);
        $refund = \App\Models\Refund::create([
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'amount' => 2000,
            'reason' => 'Test refund',
            'status' => 'processed',
            'initiated_by' => $admin->id,
        ]);

        $this->actingAs($student)->delete(route('admin.orders.destroy', $order))->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.finance.refunds.destroy', $refund))->assertRedirect();
        $this->assertDatabaseMissing('refunds', ['id' => $refund->id]);

        $this->actingAs($admin)->delete(route('admin.finance.payments.destroy', $payment))->assertRedirect();
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);

        $this->actingAs($admin)->delete(route('admin.orders.destroy', $order))->assertRedirect(route('admin.orders.index'));
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }
}
