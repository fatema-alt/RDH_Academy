<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_switch_between_bangla_and_english_locales(): void
    {
        $this->from(route('home'))
            ->get(route('locale.switch', 'bn'))
            ->assertRedirect(route('home'))
            ->assertCookie('rdh_locale', 'bn');

        $this->withSession(['locale' => 'bn'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('lang="bn"', false)
            ->assertSee('কোর্সসমূহ')
            ->assertSee('ফ্রি সেশন');

        $this->from(route('home'))
            ->get(route('locale.switch', 'en'))
            ->assertRedirect(route('home'))
            ->assertCookie('rdh_locale', 'en');

        $this->withSession(['locale' => 'en'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Free Session')
            ->assertSee('Courses');
    }

    public function test_unsupported_locale_returns_not_found(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }

    public function test_checkout_page_renders_in_bangla_and_english(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = \App\Models\User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = \App\Models\Course::firstOrFail();
        \App\Models\Cart::create(['user_id' => $student->id, 'course_id' => $course->id, 'quantity' => 1]);

        $this->actingAs($student)
            ->withSession(['locale' => 'bn'])
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('lang="bn"', false)
            ->assertSee('চেকআউট ও পেমেন্ট')
            ->assertSee('অর্ডারের সারসংক্ষেপ')
            ->assertSee('পেমেন্ট মাধ্যম নির্বাচন করুন')
            ->assertSee('পেমেন্ট জমা দিন ও অর্ডার সম্পন্ন করুন');

        $this->actingAs($student)
            ->withSession(['locale' => 'en'])
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('Checkout &amp; Payment', false)
            ->assertSee('Order Summary')
            ->assertSee('Select Payment Method');
    }
}
