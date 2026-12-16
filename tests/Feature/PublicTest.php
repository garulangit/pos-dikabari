<?php

namespace Tests\Feature;

use App\Models\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pricing_legal_pages_and_host_separation(): void
    {
        Platform::settings()->update(['monthly_price' => 50000, 'trial_days' => 0]);
        $this->get('/')->assertOk()->assertSee('Rp50.000')->assertDontSee('Coba gratis')->assertSee('previews/pos.webp');
        foreach (['privasi', 'ketentuan'] as $path) {
            $this->get('/'.$path)->assertOk()->assertSee('Draf');
        }
        config(['app.admin_url' => 'https://admin.dikabari.my.id', 'app.landing_url' => 'https://dikabari.my.id', 'app.url' => 'https://pos.dikabari.my.id']);
        $this->get('https://dikabari.my.id/login')->assertRedirect('https://pos.dikabari.my.id/login');
        $this->get('https://dikabari.my.id/pos')->assertNotFound();
        $this->get('https://admin.dikabari.my.id/register')->assertNotFound();
        $this->get('https://admin.dikabari.my.id/')->assertRedirect('https://admin.dikabari.my.id/login');
    }

    public function test_health_check_requires_a_working_platform_database(): void
    {
        config(['app.debug' => false]);
        $this->getJson('/up')->assertOk()->assertJson(['status' => 'up']);
        DB::table('platforms')->delete();
        $this->getJson('/up')->assertStatus(500)->assertExactJson(['status' => 'down']);
    }
}
