<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Support\KinetixConfig;
use App\Support\KinetixPlayerStats;
use App\Support\Worlds;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KinetixWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en']);
        $this->path = tempnam(sys_get_temp_dir(), 'kinetix');
        file_put_contents($this->path, <<<'TOML'
[world]
pvp = "optional"
[database]
name = "main"
website = "website"
[rates]
skill = 2.5 # test comment
magic = 3
loot = 1.5
bestiary = 4
proficiency = 1.25
helps_beginners = false
experience = [
    { level = 100, rate = 2.0 },
    { rate = 5, level = 1 },
]
TOML);
        config(['ot.worlds.kinetix_config' => $this->path, 'ot.client.auth_type' => 'session']);
        Schema::connection('canary')->create('characters', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('account_id');
            $table->unsignedBigInteger('experience');
            $table->unsignedTinyInteger('vocation');
        });
        Schema::connection('canary')->create('character_skills', function (Blueprint $table): void {
            $table->unsignedInteger('character_id');
            $table->unsignedTinyInteger('skill');
            $table->unsignedInteger('level');
            $table->unsignedBigInteger('tries');
        });
    }

    protected function tearDown(): void
    {
        unlink($this->path);
        parent::tearDown();
    }

    public function test_native_config_uses_actual_rates_and_pvp_type(): void
    {
        $stages = KinetixConfig::rates(Worlds::default())['stages'];
        $this->assertSame([[1, 5.0], [100, 2.0]], array_map(fn (array $s) => [$s['from'], $s['multiplier']], $stages));
        $this->get('/serverinfo')->assertOk()->assertSee('Optional PvP')
            ->assertSee('2.5x')->assertSee('3x')->assertSee('1.5x')->assertSee('4x')->assertSee('1.25x')
            ->assertSee('5x')->assertSee('2x')->assertDontSee('is not configured')->assertDontSee('Beginner experience bonus');
    }

    public function test_saved_native_stats_are_used_by_account_lookup_rankings_and_client(): void
    {
        $db = DB::connection('canary');
        $account = Account::create(['name' => 'tester', 'email' => 'native@example.com', 'password' => sha1('testpassword'), 'creation' => time()]);
        $id = $db->table('players')->insertGetId(['name' => 'Native Knight', 'account_id' => $account->id, 'level' => 1, 'vocation' => 0, 'experience' => 0, 'conditions' => '', 'group_id' => 1]);
        $new = $db->table('players')->insertGetId(['name' => 'New Character', 'account_id' => $account->id, 'level' => 1, 'vocation' => 0, 'experience' => 0, 'conditions' => '', 'group_id' => 1]);
        $db->table('characters')->insert(['id' => $id, 'account_id' => $account->id, 'experience' => 15694800, 'vocation' => 8]);
        $db->table('character_skills')->insert(['character_id' => $id, 'skill' => 3, 'level' => 99, 'tries' => 123]);
        $this->actingAs($account)->get('/account')->assertOk()->assertSee('Native Knight')->assertSee('Elite Knight')->assertSee('100');
        $this->get('/characters?name=Native+Knight')->assertOk()->assertSee('Elite Knight')->assertSee('100');
        $this->get('/highscores?category=experience')->assertOk()->assertSee('Native Knight')->assertSee('15.694.800');
        $this->get('/highscores?category=sword')->assertOk()->assertSee('99');
        $this->postJson('/api/login', ['type' => 'login', 'email' => 'native@example.com', 'password' => 'testpassword'])
            ->assertOk()->assertJsonPath('playdata.characters.0.level', 100)->assertJsonPath('playdata.characters.0.vocation', 'Elite Knight');
        $this->assertSame(1, (int) $db->table('players')->where('id', $new)->value('level'));
        $this->assertSame(123, (int) $db->table('players')->where('id', $id)->value('skill_sword_tries'));
        $db->table('characters')->where('id', $id)->update(['experience' => 15694799, 'vocation' => 4]);
        $this->get('/highscores?category=experience')->assertOk()->assertSee('15.694.799')->assertSee('Knight');
        $this->assertSame(99, (int) $db->table('players')->where('id', $id)->value('level'));
        $this->assertSame(4, (int) $db->table('players')->where('id', $id)->value('vocation'));
        $this->assertSame(15694799, (int) $db->table('characters')->where('id', $id)->value('experience'));
    }

    public function test_exact_experience_boundaries(): void
    {
        foreach ([1 => 0, 2 => 100, 3 => 200, 8 => 4200, 100 => 15694800] as $level => $experience) {
            $this->assertSame($level, KinetixPlayerStats::levelForExperience($experience));
            if ($level > 1) {
                $this->assertSame($level - 1, KinetixPlayerStats::levelForExperience($experience - 1));
            }
        }
        $this->assertGreaterThan(800000, KinetixPlayerStats::levelForExperience(PHP_INT_MAX));
    }
}
