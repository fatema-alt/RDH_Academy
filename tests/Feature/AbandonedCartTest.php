<?php

namespace Tests\Feature;

use App\Models\AbandonedCart;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbandonedCartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_checkout_form_data_is_captured_as_abandoned_cart_and_visible_in_admin(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $this->actingAs($student)->post(route('cart.add', $course->id))->assertRedirect(route('checkout.show'));

        $this->actingAs($student)->postJson(route('checkout.abandoned.capture'), [
            'student_name' => 'Nadia Islam',
            'student_email' => 'nadia@example.com',
            'student_phone' => '01812345678',
            'billing_address' => 'Banani, Dhaka',
            'payment_method' => 'bkash',
            'sender_number' => '01812345678',
            'transaction_reference' => 'TRX12345',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('abandoned_carts', [
            'student_name' => 'Nadia Islam',
            'student_email' => 'nadia@example.com',
            'student_phone' => '01812345678',
            'payment_method' => 'bkash',
            'status' => 'abandoned',
        ]);

        $adminRes = $this->actingAs($admin)->get(route('admin.abandoned-carts.index'));
        $adminRes->assertOk();
        $adminRes->assertSee('Nadia Islam');
        $adminRes->assertSee('01812345678');
        $adminRes->assertSee('Banani, Dhaka');
        $adminRes->assertSee('TRX12345');
    }

    public function test_completing_checkout_marks_abandoned_cart_as_recovered(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = Course::where('slug', 'online-beautification-course')->firstOrFail();

        $this->actingAs($student)->post(route('cart.add', $course->id));
        $this->actingAs($student)->postJson(route('checkout.abandoned.capture'), [
            'student_name' => 'Nadia Islam',
            'student_phone' => '01812345678',
        ])->assertOk();

        $this->actingAs($student)->post(route('checkout.process'), [
            'student_name' => 'Nadia Islam',
            'student_email' => $student->email,
            'student_phone' => '01812345678',
            'billing_address' => 'Banani, Dhaka',
            'payment_method' => 'bkash',
            'sender_number' => '01812345678',
            'transaction_reference' => 'TRX99999',
            'terms_accepted' => '1',
        ])->assertRedirect(route('student.orders'));

        $cart = AbandonedCart::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('recovered', $cart->status);
        $this->assertNotNull($cart->recovered_order_id);
    }
}
