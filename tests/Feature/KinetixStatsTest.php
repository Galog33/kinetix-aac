<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Support\Highscores;
use App\Support\KinetixBazaarCharacter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KinetixStatsTest extends TestCase
{
    use RefreshDatabase;

    private Account $account;

    private int $known;

    private int $newcomer;

    private int $mismatch;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ot.worlds.database' => 'kinetix_stats']);

        $db = DB::connection('canary');
        if (! collect($db->select('PRAGMA database_list'))->contains('name', 'kinetix_stats')) {
            $db->getPdo()->exec("ATTACH ':memory:' AS kinetix_stats");
        }
        $db->statement('CREATE TABLE kinetix_stats.characters (id INTEGER PRIMARY KEY, account_id INTEGER, experience INTEGER, vocation INTEGER)');
        $db->statement('CREATE TABLE kinetix_stats.character_skills (character_id INTEGER, skill INTEGER, level INTEGER, tries INTEGER)');
        $this->account = Account::create(['name' => 'stats-account', 'email' => 'stats@example.test', 'password' => sha1('test'), 'creation' => time()]);
        $add = fn ($name, $level, $vocation, $experience) => (int) $db->table('players')->insertGetId([
            'name' => $name, 'account_id' => $this->account->id, 'level' => $level,
            'vocation' => $vocation, 'experience' => $experience, 'deletion' => 0, 'conditions' => '',
        ]);
        $this->known = $add('Native Hero', 8, 4, 4200);
        $this->newcomer = $add('Never Logged', 10, 4, 9000);
        $this->mismatch = $add('Wrong Owner', 12, 4, 13000);
        $db->table('kinetix_stats.characters')->insert([
            ['id' => $this->known, 'account_id' => $this->account->id, 'experience' => 656107620398800, 'vocation' => 8],
            ['id' => $this->mismatch, 'account_id' => $this->account->id + 1, 'experience' => 999999999, 'vocation' => 6],
        ]);
        $db->table('kinetix_stats.character_skills')->insert([
            ['character_id' => $this->known, 'skill' => 0, 'level' => 35, 'tries' => 500],
            ['character_id' => $this->known, 'skill' => 3, 'level' => 125, 'tries' => 500],
        ]);
    }

    public function test_character_and_account_pages_read_native_stats_without_writing(): void
    {
        $db = DB::connection('canary');
        $before = $db->table('players')->orderBy('id')->get()->toArray();
        $this->get(route('characters', ['name' => 'Native Hero']))
            ->assertOk()->assertViewHas('character', fn ($character) => $character->level === 34020 && $character->vocation === 8);
        $this->actingAs($this->account)->get(route('account'))
            ->assertOk()->assertViewHas('players', fn ($players) => (int) $players->firstWhere('id', $this->known)->level === 34020
                && (int) $players->firstWhere('id', $this->newcomer)->level === 10
                && (int) $players->firstWhere('id', $this->mismatch)->level === 12);
        $this->assertEquals($before, $db->table('players')->orderBy('id')->get()->toArray());
    }

    public function test_highscores_use_native_values_and_preserve_unentered_or_mismatched_characters(): void
    {
        $experience = Highscores::get('experience', 0)['rows']->keyBy('name');
        $this->assertSame(34020, $experience['Native Hero']->level);
        $this->assertSame(656107620398800, $experience['Native Hero']->value);
        $this->assertSame(10, $experience['Never Logged']->level);
        $this->assertSame(12, $experience['Wrong Owner']->level);
        $this->assertSame(125, Highscores::get('sword', 5)['rows']->first()->value);
        $this->assertSame(35, Highscores::get('magic', 5)['rows']->first()->value);
        $this->assertFalse(Highscores::get('experience', 3)['rows']->contains('name', 'Native Hero'));
        $this->assertSame(34020, KinetixBazaarCharacter::levelFor(656107620398800));
    }

    public function test_kinetix_toml_shows_public_rates_and_pvp_without_reading_credentials(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'kinetix-config-');
        try {
            file_put_contents($path, str_replace("\n", "\r\n", "[world]\npvp = \"optional\"\n[database]\npassword = \"PRIVATE-TEST-PASSWORD\"\n[rates]\nskill = 2.5\nmagic = 3.0\nloot = 2.0\nexperience = [{ level = 1, rate = 4.0 }, { level = 100, rate = 2.0 }]\n"));
            config(['ot.worlds.kinetix_config' => $path, 'ot.account_creation.world_pvp_type' => null]);
            $this->get(route('serverinfo'))->assertOk()
                ->assertSee('Optional PvP')->assertSee('2.5x')->assertSee('4x')->assertDontSee('PRIVATE-TEST-PASSWORD');
        } finally {
            unlink($path);
        }
    }
}
