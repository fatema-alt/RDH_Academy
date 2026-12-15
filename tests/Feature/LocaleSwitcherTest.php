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
}
