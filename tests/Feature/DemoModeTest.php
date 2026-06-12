<?php

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_connection_is_blocked_in_demo_mode(): void
    {
        config(['seo.demo_mode' => true]);
        $this->actingAs(User::factory()->create());

        $this->get(route('google.connect'))->assertForbidden();
    }

    public function test_manual_sync_is_blocked_in_demo_mode(): void
    {
        config(['seo.demo_mode' => true]);
        $this->actingAs(User::factory()->create());
        $site = Site::create(['name' => 'Demo', 'gsc_property' => 'sc-domain:demo.example.com']);

        $this->post(route('sites.sync', $site))->assertForbidden();
    }

    public function test_sites_page_renders_for_admin(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('sites.index'))->assertOk();
    }
}
