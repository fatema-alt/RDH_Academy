<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\EpsPaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EpsPaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function configureEpsSettings(string $mode = 'sandbox'): void
    {
        Setting::setValue('eps_enabled', '1');
        Setting::setValue('eps_mode', $mode);
        Setting::setValue('eps_username', 'merchant@eps.test');
        Setting::setValue('eps_password', 'SecretPass123!');
        Setting::setValue('eps_hash_key', 'test-hash-key-123456');
        Setting::setValue('eps_merchant_id', '094980ee-1111-2222-3333-444455556666');
        Setting::setValue('eps_store_id', '35b518f6-aaaa-bbbb-cccc-ddddeeeeffff');
    }

    public function test_admin_can_configure_eps_credentials_from_admin_panel(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.content.settings.update'), [
                'eps_enabled' => '1',
                'eps_mode' => 'live',
                'eps_username' => 'rdh.live@eps.bd',
                'eps_password' => 'LiveSecret99',
                'eps_hash_key' => 'LiveHashKeyBase64==',
                'eps_merchant_id' => 'merchant-uuid-123',
                'eps_store_id' => 'store-uuid-456',
            ])
            ->assertRedirect();

        $this->assertSame('1', Setting::getValue('eps_enabled'));
        $this->assertSame('live', Setting::getValue('eps_mode'));
        $this->assertSame('rdh.live@eps.bd', Setting::getValue('eps_username'));
        $this->assertSame('LiveSecret99', Setting::getValue('eps_password'));
        $this->assertSame('LiveHashKeyBase64==', Setting::getValue('eps_hash_key'));
        $this->assertSame('merchant-uuid-123', Setting::getValue('eps_merchant_id'));
        $this->assertSame('store-uuid-456', Setting::getValue('eps_store_id'));

        $eps = app(EpsPaymentService::class);
        $this->assertTrue($eps->isEnabled());
        $this->assertSame('https://pgapi.eps.com.bd', $eps->baseUrl());
    }

    public function test_checkout_initializes_eps_payment_and_redirects_to_gateway(): void
    {
        $this->configureEpsSettings('sandbox');

        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        Cart::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'quantity' => 1,
        ]);

        Http::fake([
            'https://sandboxpgapi.eps.com.bd/v1/Auth/GetToken' => Http::response([
                'token' => 'fake-eps-jwt-token',
                'expireDate' => '2026-12-31T00:00:00Z',
                'errorMessage' => null,
                'errorCode' => null,
            ], 200),
            'https://sandboxpgapi.eps.com.bd/v1/EPSEngine/InitializeEPS' => Http::response([
                'TransactionId' => 'eps-uuid-9999',
                'RedirectURL' => 'https://sandboxpg.eps.com.bd/PG?data=eps-uuid-9999',
                'ErrorMessage' => '',
                'ErrorCode' => null,
            ], 200),
        ]);

        $response = $this->actingAs($student)
            ->post(route('checkout.process'), [
                'student_name' => $student->name,
                'student_email' => $student->email,
                'student_phone' => '01711112222',
                'billing_address' => 'Uttara, Dhaka',
                'payment_method' => 'eps',
                'terms_accepted' => '1',
            ]);

        $response->assertRedirect('https://sandboxpg.eps.com.bd/PG?data=eps-uuid-9999');

        $payment = Payment::where('gateway', 'eps')->latest('id')->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('eps-uuid-9999', $payment->gateway_payload['eps_transaction_id'] ?? null);

        $expectedAuthHash = base64_encode(hash_hmac('sha512', 'merchant@eps.test', 'test-hash-key-123456', true));
        $expectedInitHash = base64_encode(hash_hmac('sha512', $payment->transaction_reference, 'test-hash-key-123456', true));

        Http::assertSent(function ($request) use ($expectedAuthHash) {
            return $request->url() === 'https://sandboxpgapi.eps.com.bd/v1/Auth/GetToken'
                && $request->header('x-hash')[0] === $expectedAuthHash;
        });

        Http::assertSent(function ($request) use ($expectedInitHash) {
            return $request->url() === 'https://sandboxpgapi.eps.com.bd/v1/EPSEngine/InitializeEPS'
                && $request->header('x-hash')[0] === $expectedInitHash
                && $request->header('Authorization')[0] === 'Bearer fake-eps-jwt-token';
        });
    }

    public function test_eps_success_callback_verifies_server_status_and_unlocks_course(): void
    {
        $this->configureEpsSettings('sandbox');

        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $amount = $course->effectivePrice();

        $order = Order::create([
            'order_number' => 'RDH-20261223-TEST1',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'status' => 'pending',
            'payment_method' => 'eps',
        ]);
        $order->items()->create([
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => $amount,
            'quantity' => 1,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'eps',
            'transaction_reference' => '20261223120000123456',
            'idempotency_key' => 'eps-idem-1',
            'amount' => $amount,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        Http::fake([
            'https://sandboxpgapi.eps.com.bd/v1/Auth/GetToken' => Http::response([
                'token' => 'fake-eps-jwt-token',
            ], 200),
            'https://sandboxpgapi.eps.com.bd/v1/EPSEngine/CheckMerchantTransactionStatus*' => Http::response([
                'MerchantTransactionId' => '20261223120000123456',
                'EpsTransactionId' => 'C2549190401',
                'Status' => 'Success',
                'TotalAmount' => number_format($amount, 2, '.', ''),
                'FinancialEntity' => 'bKash',
            ], 200),
        ]);

        $this->actingAs($student)
            ->get(route('payment.eps.success', [
                'MerchantTransactionId' => '20261223120000123456',
                'Status' => 'Success',
            ]))
            ->assertRedirect(route('student.courses'));

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'order_id' => $order->id,
            'status' => 'active',
        ]);
    }

    public function test_eps_fail_and_cancel_callbacks_do_not_unlock_course(): void
    {
        $this->configureEpsSettings('sandbox');

        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $amount = $course->effectivePrice();

        $order = Order::create([
            'order_number' => 'RDH-20261223-FAIL1',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'status' => 'pending',
            'payment_method' => 'eps',
        ]);
        $order->items()->create([
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => $amount,
            'quantity' => 1,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'eps',
            'transaction_reference' => '20261223120000999999',
            'idempotency_key' => 'eps-idem-2',
            'amount' => $amount,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        $this->actingAs($student)
            ->get(route('payment.eps.cancel', ['MerchantTransactionId' => '20261223120000999999']))
            ->assertRedirect(route('student.orders'));

        $this->assertSame('cancelled', $payment->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, Enrollment::where('order_id', $order->id)->count());
    }

    public function test_pending_eps_payment_auto_verifies_on_student_orders_and_manual_sync(): void
    {
        $this->configureEpsSettings('sandbox');

        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $amount = $course->effectivePrice();

        $order = Order::create([
            'order_number' => 'RDH-20261226-AUTO1',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'status' => 'pending',
            'payment_method' => 'eps',
        ]);
        $order->items()->create([
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => $amount,
            'quantity' => 1,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'eps',
            'transaction_reference' => '20261226120000111222',
            'idempotency_key' => 'eps-idem-auto-1',
            'amount' => $amount,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        Http::fake([
            'https://sandboxpgapi.eps.com.bd/v1/Auth/GetToken' => Http::response([
                'token' => 'fake-eps-jwt-token',
            ], 200),
            'https://sandboxpgapi.eps.com.bd/v1/EPSEngine/CheckMerchantTransactionStatus*' => Http::response([
                'MerchantTransactionId' => '20261226120000111222',
                'Status' => 'Success',
                'TotalAmount' => (string) $amount,
                'EpsTransactionId' => 'eps-trx-auto-1',
                'FinancialEntity' => 'bKash',
            ], 200),
        ]);

        $this->actingAs($student)
            ->get(route('student.orders'))
            ->assertOk()
            ->assertSee('Paid');

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'order_id' => $order->id,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_sync_pending_eps_payment_and_reconcile_command_works(): void
    {
        $this->configureEpsSettings('sandbox');

        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();
        $amount = $course->effectivePrice();

        $order = Order::create([
            'order_number' => 'RDH-20261226-SYNC1',
            'user_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'student_phone' => '01711112222',
            'billing_address' => 'Dhaka',
            'subtotal' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'status' => 'pending',
            'payment_method' => 'eps',
        ]);
        $order->items()->create([
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => $amount,
            'quantity' => 1,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'eps',
            'transaction_reference' => '20261226120000333444',
            'idempotency_key' => 'eps-idem-sync-1',
            'amount' => $amount,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        Http::fake([
            'https://sandboxpgapi.eps.com.bd/v1/Auth/GetToken' => Http::response([
                'token' => 'fake-eps-jwt-token',
            ], 200),
            'https://sandboxpgapi.eps.com.bd/v1/EPSEngine/CheckMerchantTransactionStatus*' => Http::response([
                'merchantTransactionId' => '20261226120000333444',
                'status' => 'Success',
                'totalAmount' => (string) $amount,
                'epsTransactionId' => 'eps-trx-sync-1',
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.sync-eps', $payment))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'order_id' => $order->id,
            'status' => 'active',
        ]);
    }
}
