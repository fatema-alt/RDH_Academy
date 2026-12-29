<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FloatingSupportWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Cache::forget('rdh_settings_all');
    }

    public function test_storefront_renders_floating_support_button_with_whatsapp_phone_and_messenger(): void
    {
        Setting::setValue('contact_phone', '01816692116', 'contact');

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('id="rdh-floating-support"', false);
        $response->assertSee('id="rdh-support-toggle"', false);
        $response->assertSee('https://wa.me/8801816692116', false);
        $response->assertSee('tel:01816692116', false);
        $response->assertSee('https://m.me/rdhacademyofbeautification', false);
    }

    public function test_admin_can_customize_floating_support_channels_from_settings(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.content.settings.update'), [
                'whatsapp_number' => '01700001111',
                'support_phone' => '01900002222',
                'messenger_url' => 'https://m.me/customrdhsupport',
            ])
            ->assertRedirect();

        $response = $this->get(route('courses.index'));
        $response->assertOk();
        $response->assertSee('https://wa.me/8801700001111', false);
        $response->assertSee('tel:01900002222', false);
        $response->assertSee('https://m.me/customrdhsupport', false);
    }
}
