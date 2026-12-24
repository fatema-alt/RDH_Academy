<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCouponTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_view_create_update_toggle_and_delete_coupons(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.coupons.index'))
            ->assertOk()
            ->assertSee('RDH10')
            ->assertSee('BRIDAL500');

        // Create coupon (lowercase code should be normalized to uppercase)
        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'eid25',
                'type' => 'percentage',
                'value' => 25,
                'min_order_amount' => 1500,
                'max_uses' => 100,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $coupon = Coupon::where('code', 'EID25')->firstOrFail();
        $this->assertSame('percentage', $coupon->type);
        $this->assertEquals(25.0, (float) $coupon->value);
        $this->assertTrue($coupon->is_active);

        // Percentage > 100 should fail validation
        $this->actingAs($admin)
            ->post(route('admin.coupons.store'), [
                'code' => 'BAD150',
                'type' => 'percentage',
                'value' => 150,
            ])
            ->assertSessionHasErrors('value');

        // Update coupon
        $this->actingAs($admin)
            ->put(route('admin.coupons.update', $coupon), [
                'code' => 'EID500',
                'type' => 'fixed',
                'value' => 500,
                'min_order_amount' => 2000,
                'max_uses' => 50,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $coupon->refresh();
        $this->assertSame('EID500', $coupon->code);
        $this->assertSame('fixed', $coupon->type);
        $this->assertEquals(500.0, (float) $coupon->value);

        // Toggle active status
        $this->actingAs($admin)
            ->post(route('admin.coupons.toggle', $coupon))
            ->assertRedirect();

        $this->assertFalse($coupon->fresh()->is_active);

        // Delete coupon
        $this->actingAs($admin)
            ->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect();

        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);
    }

    public function test_student_cannot_access_admin_coupons(): void
    {
        $student = User::where('email', 'student@rdhacademy.com')->firstOrFail();

        $this->actingAs($student)
            ->get(route('admin.coupons.index'))
            ->assertForbidden();
    }
}
