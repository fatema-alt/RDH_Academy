<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DataLayerSpecificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_home_page_initializes_datalayer_and_pushes_page_view_and_tel_link(): void
    {
        $res = $this->get(route('home'));
        $res->assertOk();
        $res->assertSee('window.dataLayer = window.dataLayer || [];', false);
        $res->assertSee("event: 'page_view'", false);
        $res->assertSee('href="tel:', false);
    }

    public function test_course_show_pushes_view_item_datalayer_with_ga4_and_detail_products(): void
    {
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $res = $this->get(route('courses.show', $course->slug));
        $res->assertOk();
        $res->assertSee('"event":"view_item"', false);
        $res->assertSee('"item_id":"' . $course->id . '"', false);
        $res->assertSee('"item_name":' . json_encode($course->title), false);
        $res->assertSee('"detail":{"products":', false);
        $res->assertSee('"currency":"BDT"', false);
        $res->assertSee('"currencyCode":"BDT"', false);
    }

    public function test_add_to_cart_and_checkout_push_add_to_cart_and_begin_checkout(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $addRes = $this->actingAs($student)->post(route('cart.add', $course->id));
        $addRes->assertRedirect(route('checkout.show'));

        $checkoutRes = $this->actingAs($student)->get(route('checkout.show'));
        $checkoutRes->assertOk();
        $checkoutRes->assertSee('"event":"add_to_cart"', false);
        $checkoutRes->assertSee('"event":"begin_checkout"', false);
        $checkoutRes->assertSee('"item_id":"' . $course->id . '"', false);
    }

    public function test_purchase_datalayer_includes_ecommerce_and_order_data_customer_billing(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $order = Order::create([
            'order_number' => 'RDH-TEST-9999',
            'user_id' => $student->id,
            'student_name' => 'Ayesha Rahman',
            'student_email' => 'ayesha@example.com',
            'student_phone' => '01711223344',
            'billing_address' => 'Dhaka',
            'subtotal' => 5000,
            'discount_amount' => 0,
            'total_amount' => 5000,
            'status' => 'pending',
            'payment_method' => 'bkash',
            'terms_accepted_at' => now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'course_id' => $course->id,
            'title' => $course->title,
            'price' => 5000,
            'quantity' => 1,
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'user_id' => $student->id,
            'gateway' => 'bkash',
            'transaction_reference' => 'BKASH-DL-TEST',
            'idempotency_key' => (string) Str::uuid(),
            'amount' => 5000,
            'currency' => 'BDT',
            'status' => 'pending',
        ]);

        $sig = hash_hmac('sha256', $payment->transaction_reference . '|' . $payment->amount . '|paid', config('app.key'));

        $callbackRes = $this->actingAs($student)->post(route('payment.callback'), [
            'transaction_reference' => $payment->transaction_reference,
            'idempotency_key' => $payment->idempotency_key,
            'gateway_status' => 'paid',
            'signature' => $sig,
        ]);
        $callbackRes->assertRedirect(route('student.courses'));

        $coursesRes = $this->actingAs($student)->get(route('student.courses'));
        $coursesRes->assertOk();
        $coursesRes->assertSee('"event":"purchase"', false);
        $coursesRes->assertSee('"transaction_id":"RDH-TEST-9999"', false);
        $coursesRes->assertSee('"orderData":{"customer":{"billing":', false);
        $coursesRes->assertSee('"email":"ayesha@example.com"', false);
        $coursesRes->assertSee('"phone":"01711223344"', false);
        $coursesRes->assertSee('"first_name":"Ayesha"', false);
        $coursesRes->assertSee('"last_name":"Rahman"', false);
    }

    public function test_gtm_id_is_rendered_and_customizable_from_admin_settings(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtm.js?id=GTM-MPXK36F7', false);

        $this->actingAs($admin)->post(route('admin.content.settings.update'), [
            'gtm_id' => 'GTM-CUSTOM99',
            'stape_server_url' => 'https://gtm.rdhacademy.com',
        ])->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://gtm.rdhacademy.com/gtm.js?id=GTM-CUSTOM99', false);
    }
}
