<?php

namespace Tests\Feature;

use App\Support\CanaryWorld;
use App\Support\KinetixConfig;
use App\Support\Worlds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PvP e rates da página do mundo, lidos do config.toml de cada mundo do Kinetix. */
class WorldRatesKinetixTest extends TestCase
{
    use RefreshDatabase;

    /** @var string[] */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['ot.client.canary_config' => '', 'ot.client.world_name' => 'Kinetix', 'ot.account_creation.world_pvp_type' => null]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->files);
        parent::tearDown();
    }

    private function toml(string $contents): string
    {
        return $this->files[] = tap(tempnam(sys_get_temp_dir(), 'kinetix'), fn (string $path) => file_put_contents($path, $contents));
    }

    public function test_world_page_shows_pvp_and_rates_and_nothing_else_of_the_file(): void
    {
        config(['ot.worlds.kinetix_config' => $this->toml(str_replace("\n", "\r\n", <<<'TOML'
            [world]
            pvp = "retro-hardcore" # comentário
            [database]
            password = "SEGREDO"
            skill = 77.0
            [rates]
            # skill = 88.0
            skill = 2.5
            loot = 3
            helps_beginners = false
            experience = [
                { level = 51, rate = 4.0 },
                { level = 9, rate = 6.5 },
            ]
            [status]
            magic = 99.0
            TOML))]);

        $this->get(route('worlds.show', 'Kinetix'))->assertOk()
            ->assertSee('Retro Hardcore PvP')->assertSee('Rates do Mundo')->assertSee('2.5x')->assertSee('6.5x')
            ->assertDontSee('SEGREDO')->assertDontSee('iniciantes');

        $rates = KinetixConfig::rates(Worlds::default());
        $this->assertSame([[1, 8, 1.0], [9, 50, 6.5], [51, null, 4.0]], array_map('array_values', $rates['stages']));
        $this->assertSame(['Skill' => 2.5, 'Magic Level' => 1.0, 'Loot' => 3.0, 'Bestiário' => 1.0, 'Proficiência de Arma' => 1.0], $rates['others']);
        $this->assertSame(4, CanaryWorld::pvpType());
    }

    public function test_what_the_file_leaves_out_has_the_default_of_the_server(): void
    {
        config(['ot.worlds.kinetix_config' => $this->toml("[world]\nid = 1\n")]);

        $this->get(route('worlds.show', 'Kinetix'))->assertOk()->assertSee('Open PvP')->assertSee('iniciantes');
        $this->assertSame([['from' => 1, 'to' => null, 'multiplier' => 1.0]], KinetixConfig::rates(Worlds::default())['stages']);
    }

    public function test_each_world_reads_its_own_file(): void
    {
        config(['ot.worlds.list' => [
            ['id' => 1, 'name' => 'Auroria', 'kinetix_config' => $this->toml("[world]\npvp = \"optional\"\n[rates]\nskill = 3.0\n")],
            ['id' => 2, 'name' => 'Belaria', 'kinetix_config' => $this->toml("[world]\npvp = \"hardcore\"\n[rates]\nskill = 5.0\n")],
        ]]);

        $this->get(route('worlds.show', 'Auroria'))->assertOk()->assertSee('Optional PvP')->assertSee('3x')->assertDontSee('5x');
        $this->get(route('worlds.show', 'Belaria'))->assertOk()->assertSee('Hardcore PvP')->assertSee('5x')->assertDontSee('3x');
    }

    public function test_without_the_file_the_page_has_no_rates(): void
    {
        foreach ([null, 'nao-existe.toml'] as $path) {
            config(['ot.worlds.kinetix_config' => $path]);
            $this->get(route('worlds.show', 'Kinetix'))->assertOk()->assertDontSee('Rates do Mundo');
        }
    }

    public function test_server_info_lists_each_world_without_the_config_of_canary(): void
    {
        config(['ot.client.canary_config' => base_path('tests/fixtures/canary/config.lua'), 'ot.worlds.list' => [
            ['id' => 1, 'name' => 'Auroria', 'kinetix_config' => $this->toml("[world]\npvp = \"optional\"\n[rates]\nskill = 3.0\n")],
            ['id' => 2, 'name' => 'Belaria', 'kinetix_config' => $this->toml("[world]\npvp = \"hardcore\"\n[rates]\nskill = 5.0\n")],
            ['id' => 3, 'name' => 'Celesta', 'kinetix_config' => 'nao-existe.toml'],
        ]]);

        $this->get('/serverinfo')->assertOk()
            ->assertSeeInOrder(['Auroria', 'Optional PvP', '3x', 'Belaria', 'Hardcore PvP', '5x', 'Celesta', 'Rates não disponíveis'])
            ->assertSee(route('worlds.show', 'Belaria'))
            ->assertDontSee('Rates do Servidor')->assertDontSee('em zona de proteção')->assertDontSee('Comandos de Casa');
    }
}
