<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingBuilderPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_builder_live_preview_renders_unsaved_custom_sections(): void
    {
        $admin = User::where('email', 'admin@rdhacademy.com')->firstOrFail();

        $sections = [
            [
                'id' => 'custom_123',
                'type' => 'custom_text',
                'label' => 'Promo Block',
                'enabled' => true,
                'eyebrow' => 'LIVE PREVIEW TEST',
                'heading' => 'Unsaved Custom Heading',
                'body' => 'Visible immediately in the center preview pane.',
                'cta_text' => 'Join Now',
                'cta_url' => '/courses',
                'bg_style' => 'ivory',
            ],
        ];

        $res = $this->actingAs($admin)->post(route('admin.landing-builder.preview'), [
            'page' => 'home',
            'sections_json' => json_encode($sections),
        ]);

        $res->assertOk();
        $res->assertSee('Unsaved Custom Heading');
        $res->assertSee('Visible immediately in the center preview pane.');
    }
}
