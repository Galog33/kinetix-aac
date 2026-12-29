<?php

namespace Tests\Feature;

use Tests\TestCase;

class InfoPagesTest extends TestCase
{
    public function test_server_info_reads_config_and_stages(): void
    {
        config(['ot.client.canary_config' => base_path('tests/fixtures/canary/config.lua'), 'ot.account_creation.world_pvp_type' => null]);

        $this->get('/serverinfo')->assertOk()
            ->assertSee('06:00')->assertSee('Open PvP')
            ->assertSee('From Level')->assertSee('1.5x')->assertSee('∞')->assertSee('15x')
            ->assertSee('Monthly')->assertSee('30 days')
            ->assertSee('24 hours')->assertSee('45 days')
            ->assertSee('in protection zone')
            ->assertDontSee('is not configured');
    }

    public function test_server_info_without_config_still_renders(): void
    {
        config(['ot.client.canary_config' => null]);
        $this->get('/serverinfo')->assertOk()->assertSee('is not configured');
    }

    public function test_vip_guide_and_download_pages(): void
    {
        $this->get('/vip')->assertOk()->assertSee('VIP Benefits')->assertSee('✓', false);
        $this->get('/guide')->assertOk()->assertSee('Step 1: Download the Client')->assertSee('Get Coins')->assertSee('/download')->assertSee('Monk')->assertSee('Step 4: Explore the World')->assertSee('Thais')->assertSee('/legal/rules')->assertSee('/worlds');

        config(['ot.download.client_url' => null]);
        $this->get('/download')->assertOk()->assertSee('Unavailable')->assertSee('System Requirements');

        config(['ot.download.client_url' => 'https://example.com/client.zip']);
        $this->get('/download')->assertSee('https://example.com/client.zip')->assertSee('Download for Windows');
    }
}
