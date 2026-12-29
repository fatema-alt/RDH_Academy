<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleSwitcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_website_renders_in_bangla_only_and_english_switch_is_removed(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="bn"', false)
            ->assertSee('কোর্সসমূহ')
            ->assertSee('ফ্রি সেশন')
            ->assertDontSee('/locale/en');

        $this->get('/locale/en')->assertNotFound();
        $this->get('/locale/bn')->assertNotFound();

        $this->withSession(['locale' => 'en'])
            ->get(route('home', ['lang' => 'en']))
            ->assertOk()
            ->assertSee('lang="bn"', false)
            ->assertSee('কোর্সসমূহ');
    }

    public function test_checkout_page_renders_in_bangla(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $student = \App\Models\User::where('email', 'student@rdhacademy.com')->firstOrFail();
        $course = \App\Models\Course::firstOrFail();
        \App\Models\Cart::create(['user_id' => $student->id, 'course_id' => $course->id, 'quantity' => 1]);

        $this->actingAs($student)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('lang="bn"', false)
            ->assertSee('চেকআউট ও পেমেন্ট')
            ->assertSee('অর্ডারের সারসংক্ষেপ')
            ->assertSee('পেমেন্ট মাধ্যম নির্বাচন করুন')
            ->assertSee('পেমেন্ট জমা দিন ও অর্ডার সম্পন্ন করুন');
    }
}
