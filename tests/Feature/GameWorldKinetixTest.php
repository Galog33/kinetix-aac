<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Models\Canary\Player;
use App\Support\GameWorld;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Páginas públicas com o mundo no banco do Kinetix (ot.worlds.database). */
class GameWorldKinetixTest extends TestCase
{
    use RefreshDatabase;

    /** Só as colunas que o site lê (crates/kinetix-db/migrations do servidor). */
    private const TABLES = [
        'characters' => 'id, name, vocation, sex, experience, town_id default 1, look default 128, look_head default 0, look_body default 0, look_legs default 0, look_feet default 0, look_addons default 0, charm_points default 0, last_login_at, last_logout_at',
        'character_skills' => 'character_id, skill, level, tries',
        'character_banks' => 'character_id, balance',
        'character_scores' => 'character_id, ranking, points',
        'character_data' => 'character_id, name, value',
        'character_falls' => 'character_id, position, fell_at, level, fell_by',
        'houses' => 'id, owner_id',
        'guilds' => 'id, name, motto, bank, description, emblem, takes_applications, is_active, ends_at, founded_at',
        'guild_ranks' => 'id, guild_id, name, level, place',
        'guild_members' => 'character_id, guild_id, rank_id, nick, joined_at',
        'guild_invitations' => 'character_id, guild_id, invited_at',
        'server_runs' => 'id, started_at',
        'world_data' => 'name, value',
    ];

    private Account $account;

    private int $knight;

    private int $druid;

    private int $novice;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ot.client.canary_config' => '', 'ot.worlds.database' => 'kinetix']);

        // O banco do mundo fica no mesmo servidor MySQL; no SQLite dos testes, é um banco anexado.
        $db = DB::connection('canary');
        if (! collect($db->select('PRAGMA database_list'))->contains('name', 'kinetix')) {
            $db->getPdo()->exec("ATTACH ':memory:' AS kinetix");
        }
        // O MySQL já tem estas funções.
        $db->getPdo()->sqliteCreateFunction('POW', fn ($x, $y) => (float) $x ** (float) $y, 2);
        $db->getPdo()->sqliteCreateFunction('SQRT', fn ($x) => sqrt((float) $x), 1);
        $db->getPdo()->sqliteCreateFunction('TO_DAYS', fn (?string $at) => $at === null ? null : intdiv(strtotime("{$at} UTC"), 86400) + 719528, 1);
        $db->getPdo()->sqliteCreateFunction('TIME_TO_SEC', fn (?string $at) => $at === null ? null : strtotime("{$at} UTC") % 86400, 1);
        $db->getPdo()->sqliteCreateFunction('FLOOR', fn ($x) => (int) floor((float) $x), 1);
        $db->getPdo()->sqliteCreateCollation('utf8mb4_0900_ai_ci', strcasecmp(...));
        $db->getPdo()->sqliteCreateFunction('SUBSTRING_INDEX', function (string $text, string $mark, int $count) {
            $parts = explode($mark, $text);

            return implode($mark, $count > 0 ? array_slice($parts, 0, $count) : array_slice($parts, $count));
        }, 3);
        foreach (self::TABLES as $table => $columns) {
            $db->statement("CREATE TABLE kinetix.{$table} ({$columns})");
        }

        // O site conhece todos como nível 8; no jogo, o knight é 100 e o druid, 50. O novato nunca entrou.
        $this->account = Account::create(['name' => 'acc', 'email' => 'a@example.com', 'password' => sha1('secret'), 'creation' => time()]);
        $this->knight = $this->character('Rust Knight', 4, ['vocation' => 8, 'experience' => 15_694_800, 'charm_points' => 1000]);
        $this->druid = $this->character('Moss Druid', 2, ['vocation' => 6, 'experience' => 1_847_300]);
        $this->novice = $this->character('New Novice', 1);
        $this->own('server_runs', ['id' => 1, 'started_at' => '2026-12-28 10:00:00']);
    }

    /** @param  array<string, mixed>|null  $own */
    private function character(string $name, int $vocation, ?array $own = null): int
    {
        $id = (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $this->account->id, 'level' => 8, 'vocation' => $vocation, 'sex' => 1, 'experience' => 4200,
            'deletion' => 0, 'conditions' => '', 'town_id' => 1, 'group_id' => 1,
        ]);
        if ($own) {
            $this->own('characters', ['id' => $id, 'name' => $name, 'sex' => 1] + $own);
        }

        return $id;
    }

    /** @param  array<string, mixed>  $row */
    private function own(string $table, array $row): void
    {
        DB::connection('canary')->table("kinetix.{$table}")->insert($row);
    }

    private function seen(int $id, ?string $login, ?string $logout): void
    {
        DB::connection('canary')->table('kinetix.characters')->where('id', $id)->update(['last_login_at' => $login, 'last_logout_at' => $logout]);
    }

    private function fall(int $id, string $by, int $level = 90, int $ago = 60): void
    {
        static $position = 0;
        $this->own('character_falls', ['character_id' => $id, 'position' => $position++, 'fell_at' => time() - $ago, 'level' => $level, 'fell_by' => $by]);
    }

    public function test_rankings_use_the_data_of_the_game(): void
    {
        $this->own('character_skills', ['character_id' => $this->druid, 'skill' => 0, 'level' => 77, 'tries' => 0]);
        $this->own('character_scores', ['character_id' => $this->druid, 'ranking' => 14, 'points' => 345]);

        $this->get('/highscores')->assertOk()->assertSeeInOrder(['Rust Knight', '15.694.800', 'Moss Druid', '1.847.300', 'New Novice', '4.200']);
        $this->get('/highscores?category=magic')->assertOk()->assertSeeInOrder(['Moss Druid', '77', 'Rust Knight']);
        $this->get('/highscores?category=bosstotalpoints')->assertOk()->assertSeeInOrder(['Moss Druid', '345', 'Rust Knight']);
        $this->get('/highscores?category=charmtotalpoints')->assertOk()->assertSeeInOrder(['Rust Knight', '1.000', 'Moss Druid'])->assertDontSee('New Novice');
        $this->get('/highscores?vocation=5')->assertOk()->assertSee('Rust Knight')->assertDontSee('Moss Druid');
    }

    public function test_online_are_those_who_entered_since_the_server_opened_and_did_not_leave(): void
    {
        foreach ([
            [null, null, false],
            ['2026-12-28 09:00:00', null, false], // o servidor caiu e abriu de novo
            ['2026-12-28 11:00:00', '2026-12-28 09:00:00', true],
            ['2026-12-28 11:00:00', null, true],
            ['2026-12-28 11:00:00', '2026-12-28 12:00:00', false],
        ] as [$login, $logout, $online]) {
            $this->seen($this->knight, $login, $logout);
            $this->assertSame($online ? [$this->knight] : [], GameWorld::online()->pluck('player_id')->all(), "{$login} / {$logout}");
        }

        $this->seen($this->druid, '2026-12-28 11:00:00', null);
        $world = GameWorld::characters()->count();
        $this->assertSame(3, $world);
        $this->get('/worlds/'.rawurlencode(config('ot.client.world_name')))->assertOk()
            ->assertSee('Moss Druid')->assertDontSee('Rust Knight');
    }

    public function test_character_page_shows_the_game(): void
    {
        DB::connection('canary')->table('houses')->insert(['id' => 7, 'owner' => $this->druid, 'name' => 'Pirate Shipwreck 2', 'town_id' => 1]);
        $this->own('houses', ['id' => 7, 'owner_id' => $this->knight]);
        $this->own('character_data', ['character_id' => $this->knight, 'name' => 'achievements.points', 'value' => '77.0']);
        $this->fall($this->knight, 'a rat and by Moss Druid');
        $this->fall($this->knight, '', 91);

        $this->get('/characters?name=rust+knight')->assertOk()
            ->assertSee('Elite Knight')->assertSee('Pirate Shipwreck 2')->assertSee('77')
            ->assertSee('<strong>90</strong> por', false)->assertDontSee('<strong>91</strong> por', false)
            ->assertSeeInOrder(['a rat', 'maior dano por', 'Moss Druid'])
            ->assertSeeInOrder(['Personagens nesta Conta', 'Rust Knight', '100', 'Moss Druid', '50', 'New Novice', '8']);
        $this->get('/characters?name=Moss+Druid')->assertOk()->assertDontSee('Pirate Shipwreck 2');
    }

    public function test_deaths_tell_players_from_creatures(): void
    {
        $this->fall($this->knight, 'a rat and by Moss Druid');
        $this->fall($this->druid, 'Rust Knight', 40);
        $this->fall($this->druid, 'a dragon', 41, 3 * 86400);

        // Sem isto o MySQL recusa a consulta quando a regra de texto do banco é outra; o SQLite não reclamaria.
        $this->assertSame(2, substr_count(GameWorld::deaths()->toSql(), 'COLLATE utf8mb4_0900_ai_ci'));
        $deaths = GameWorld::deaths()->orderBy('level')->get();
        $this->assertSame([['Rust Knight', 1, 'Rust Knight', 1], ['a dragon', 0, 'a dragon', 0], ['a rat', 0, 'Moss Druid', 1]],
            $deaths->map(fn ($d) => [$d->killed_by, (int) $d->is_player, $d->mostdamage_by, (int) $d->mostdamage_is_player])->all());

        $this->get('/deaths')->assertOk()->assertSee('a dragon')->assertSee('a rat');
        $this->get('/deaths?type=pvp')->assertOk()->assertSee('a rat')->assertDontSee('a dragon');
        $this->get('/deaths?type=pve')->assertOk()->assertSee('a dragon')->assertDontSee('a rat');
        $this->get('/deaths?level=90')->assertOk()->assertSee('a rat')->assertDontSee('a dragon');
        $this->get('/killstats')->assertOk()->assertSeeInOrder(['Jogadores', '1', '1', 'A Dragon', '0', '1', 'A Rat', '1', '1', 'Total', '2', '3']);
    }

    public function test_client_gets_the_characters_and_the_creatures_of_the_day(): void
    {
        $this->own('world_data', ['name' => 'boosted.creature', 'value' => '{"name": "Dragon", "race": 34}']);
        $this->own('world_data', ['name' => 'boosted.boss', 'value' => '{"name": "Oberon", "race": 1576}']);
        $this->own('world_data', ['name' => 'online-record', 'value' => '42']);
        $this->own('world_data', ['name' => 'daily-reward.saves', 'value' => '5']);
        foreach ([[$this->knight, '5.0'], [$this->druid, '4']] as [$id, $day]) {
            $this->own('character_data', ['character_id' => $id, 'name' => 'daily-reward.claimed-server-save', 'value' => $day]);
        }

        $this->assertSame(42, GameWorld::onlineRecord());
        $this->assertSame([$this->knight], GameWorld::dailyRewardTaken([$this->knight, $this->druid, $this->novice]));
        $this->postJson(route('client.login'), ['type' => 'boostedcreature'])->assertOk()
            ->assertJson(['creatureraceid' => 34, 'bossraceid' => 1576]);
        $this->get('/news')->assertOk()->assertSee('Dragon')->assertSee('Oberon');

        $levels = Player::played()->where('account_id', $this->account->id)->orderBy('name')->pluck('level', 'name')->map(fn ($l) => (int) $l)->all();
        $this->assertSame(['Moss Druid' => 50, 'New Novice' => 8, 'Rust Knight' => 100], $levels);
        $this->actingAs($this->account)->get(route('account'))->assertOk()->assertSee('Level 100');
    }

    public function test_the_website_does_not_write_in_the_world(): void
    {
        $player = Player::played()->where('name', 'Rust Knight')->firstOrFail();
        $player->update(['comment' => 'Oi']);

        $this->assertSame('Oi', DB::connection('canary')->table('players')->where('id', $this->knight)->value('comment'));
        $this->assertSame(8, (int) DB::connection('canary')->table('players')->where('id', $this->knight)->value('level'));
    }
}
