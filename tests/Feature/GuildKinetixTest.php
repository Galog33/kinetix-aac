<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\StaffMember;
use App\Support\GuildEmblem;
use App\Support\Guilds;
use App\Support\GuildWars;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Páginas de guilda com o mundo no banco do Kinetix: a guilda muda dentro do jogo e o site só mostra. */
class GuildKinetixTest extends TestCase
{
    use RefreshDatabase;

    /** Só as colunas que o site lê (crates/kinetix-db/migrations/0004_guilds.sql do servidor). */
    private const TABLES = [
        'characters' => 'id, name, vocation, sex, experience, town_id default 1, look default 128, look_head default 0, look_body default 0, look_legs default 0, look_feet default 0, look_addons default 0, charm_points default 0, last_login_at, last_logout_at',
        'character_banks' => 'character_id, balance',
        'character_data' => 'character_id, name, value',
        'character_falls' => 'character_id, position, fell_at, level, fell_by',
        'houses' => 'id, owner_id, guild_id',
        'server_runs' => 'id, started_at',
        'world_data' => 'name, value',
        'guilds' => "id, name collate nocase, motto default '', bank default 0, description default '', emblem default 0, takes_applications default 0, is_active default 1, ends_at, founded_at default '2026-12-01 12:00:00'",
        'guild_ranks' => 'id, guild_id, name, level, place',
        'guild_members' => "character_id, guild_id, rank_id, nick default '', joined_at default '2026-12-02 15:00:00'",
        'guild_invitations' => 'character_id, guild_id, invited_at',
        'guild_log' => "id, guild_id, happened_at, kind, who default '', whom default '', gold default 0, detail default ''",
        'guild_events' => "id, guild_id, title, text default '', starts_at, is_public default 0, announced_by default ''",
        'guild_wars' => "id, guild_id, enemy_id, guild_name, enemy_name, offered_at default '2026-12-03 12:00:00', turn_id default 0, is_accepted default 0, started_at, ends_at, days default 7, kill_limit default 10, guild_fee default 0, enemy_fee default 0, comment default '', outcome, winner_id, prize default 0",
        'guild_war_kills' => 'id, war_id, guild_id, killer, victim, killed_at',
    ];

    private Account $leader;

    private Account $outsider;

    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-29 12:00:00');
        config(['ot.client.canary_config' => '', 'ot.worlds.database' => 'kinetix']);
        $db = DB::connection('canary');
        if (! collect($db->select('PRAGMA database_list'))->contains('name', 'kinetix')) {
            $db->getPdo()->exec("ATTACH ':memory:' AS kinetix");
        }
        // O MySQL já tem estas funções.
        $pdo = $db->getPdo();
        $pdo->sqliteCreateFunction('POW', fn ($x, $y) => (float) $x ** (float) $y, 2);
        $pdo->sqliteCreateFunction('SQRT', fn ($x) => sqrt((float) $x), 1);
        $pdo->sqliteCreateFunction('FLOOR', fn ($x) => (int) floor((float) $x), 1);
        $pdo->sqliteCreateFunction('TO_DAYS', fn (?string $at) => $at === null ? null : intdiv(strtotime("{$at} UTC"), 86400) + 719528, 1);
        $pdo->sqliteCreateFunction('TIME_TO_SEC', fn (?string $at) => $at === null ? null : strtotime("{$at} UTC") % 86400, 1);
        $pdo->sqliteCreateCollation('utf8mb4_0900_ai_ci', strcasecmp(...));
        $pdo->sqliteCreateFunction('SUBSTRING_INDEX', fn (string $text, string $mark, int $count) => $count > 0 ? explode($mark, $text)[0] : last(explode($mark, $text)), 3);
        foreach (self::TABLES as $table => $columns) {
            $db->statement("CREATE TABLE kinetix.{$table} ({$columns})");
        }
        $this->own('server_runs', ['id' => 1, 'started_at' => '2026-12-28 10:00:00']);

        $this->leader = $this->account('leader');
        $this->outsider = $this->account('outsider');
        $this->character($this->leader, 'Rose Chief');
        $this->character($this->outsider, 'Green Chief');
        $this->character($this->outsider, 'Lone Wolf');
        $this->own('guilds', ['id' => 7, 'name' => 'Rose Guard', 'motto' => 'Secret meeting at dawn', 'bank' => 9000, 'description' => 'We guard the roses.',
            'emblem' => (7 << 24) | (94 << 16) | (114 << 8) | 2, 'takes_applications' => 1]);
        $this->own('guilds', ['id' => 8, 'name' => 'Green Guard', 'is_active' => 0, 'ends_at' => '2026-12-31 13:00:00']);
        foreach ([7 => 'Rose Chief', 8 => 'Green Chief'] as $guild => $chief) {
            foreach ([3 => 'Leader', 2 => 'Vice Leader', 1 => 'Member'] as $level => $rank) {
                $this->own('guild_ranks', ['id' => $guild * 10 + $level, 'guild_id' => $guild, 'name' => $rank, 'level' => $level, 'place' => 4 - $level]);
            }
            $this->own('guild_members', ['character_id' => $this->ids[$chief], 'guild_id' => $guild, 'rank_id' => $guild * 10 + 3]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function account(string $name): Account
    {
        return Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('secret'), 'creation' => time()]);
    }

    private function character(Account $account, string $name): void
    {
        $this->ids[$name] = (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $account->id, 'level' => 8, 'vocation' => 4, 'sex' => 1, 'experience' => 4200,
            'deletion' => 0, 'conditions' => '', 'town_id' => 1, 'group_id' => 1,
        ]);
        $this->own('characters', ['id' => $this->ids[$name], 'name' => $name, 'sex' => 1, 'vocation' => 8, 'experience' => 15_694_800]);
    }

    /** @param  array<string, mixed>  $row */
    private function own(string $table, array $row): void
    {
        DB::connection('canary')->table("kinetix.{$table}")->insert($row);
    }

    public function test_list_shows_guilds_of_the_game_without_the_way_to_create(): void
    {
        $this->actingAs($this->leader)->get(route('guilds'))->assertOk()
            ->assertSee('Rose Guard')->assertSee('We guard the roses.')->assertSee('1 membro')->assertSee('Aceitando candidaturas')
            ->assertSee('Em formação')->assertSee('gd-symbol')->assertSee('criadas e cuidadas dentro do jogo')
            ->assertDontSee('Criar Guilda')->assertDontSee('Secret meeting at dawn');
        $this->get(route('guilds', ['name' => 'green']))->assertOk()->assertSee('Green Guard')->assertDontSee('Rose Guard');
    }

    public function test_page_shows_members_in_the_order_of_the_ranks(): void
    {
        $this->own('guild_ranks', ['id' => 70, 'guild_id' => 7, 'name' => 'Recruit', 'level' => 1, 'place' => 4]);
        $this->character($this->outsider, 'Aaron Low');
        $this->character($this->outsider, 'Zoe High');
        $this->own('guild_members', ['character_id' => $this->ids['Aaron Low'], 'guild_id' => 7, 'rank_id' => 70]);
        $this->own('guild_members', ['character_id' => $this->ids['Zoe High'], 'guild_id' => 7, 'rank_id' => 71, 'nick' => 'Gardener']);

        $page = $this->get(route('guilds.show', 'rose guard'))->assertOk()
            ->assertSeeInOrder(['Rose Chief', 'Zoe High', 'Gardener', 'Aaron Low'])->assertSee('We guard the roses.')
            ->assertSee('02/12/2026')->assertDontSee('Secret meeting at dawn')->assertDontSee('Registro')->assertDontSee('Gerenciar');
        $this->assertSame(100, (int) Guilds::members(7)->first()->level);
        $page->assertViewHas('leader', fn ($leader) => $leader->name === 'Rose Chief');
    }

    public function test_members_read_the_message_and_the_log_and_change_nothing(): void
    {
        $this->own('guild_log', ['id' => 1, 'guild_id' => 7, 'happened_at' => '2026-12-28 23:30:00', 'kind' => 1, 'who' => 'Rose Chief']);
        $this->own('guild_log', ['id' => 2, 'guild_id' => 7, 'happened_at' => '2026-12-29 10:00:00', 'kind' => 14, 'who' => 'Rose Chief', 'gold' => 1500000]);
        $this->own('guild_log', ['id' => 3, 'guild_id' => 8, 'happened_at' => '2026-12-29 10:00:00', 'kind' => 1, 'who' => 'Green Chief']);

        $this->actingAs($this->leader)->get(route('guilds.show', 'Rose Guard'))->assertOk()
            ->assertSee('Secret meeting at dawn')->assertSee('Registro')
            ->assertDontSee('Gerenciar')->assertDontSee('Salvar Título')->assertDontSee('Convidar');
        $this->get(route('guilds.events', 'Rose Guard'))->assertOk()
            ->assertSeeInOrder(['Rose Chief depositou 1.500.000 gold.', 'Rose Chief fundou a guilda.'])->assertDontSee('Green Chief');
        $this->actingAs($this->outsider)->get(route('guilds.events', 'Rose Guard'))->assertForbidden();
    }

    public function test_events_are_for_everyone_or_only_for_members(): void
    {
        $this->own('guild_events', ['id' => 1, 'guild_id' => 7, 'title' => 'Open hunt', 'starts_at' => '2026-12-31 23:00:00', 'is_public' => 1, 'announced_by' => 'Rose Chief', 'text' => 'Bring <b>runes</b>']);
        $this->own('guild_events', ['id' => 2, 'guild_id' => 7, 'title' => 'Secret council', 'starts_at' => '2026-12-29 11:00:00']);
        $this->own('guild_events', ['id' => 3, 'guild_id' => 8, 'title' => 'Green party', 'starts_at' => '2026-12-31 23:00:00', 'is_public' => 1]);
        $page = route('guilds.show', 'Rose Guard');

        $this->get($page)->assertOk()->assertSee('Open hunt')->assertSee('31/12/2026 20:00')->assertSee('Bring <b>runes</b>')
            ->assertDontSee('Secret council')->assertDontSee('Green party');
        $this->actingAs($this->outsider)->get($page)->assertDontSee('Secret council');
        $this->actingAs($this->leader)->get($page)->assertSeeInOrder(['Secret council', 'Só membros', 'Já começou', 'Open hunt']);

        foreach ([37 => 'Officer', 38 => 'Open hunt', 39 => 'Open hunt', 40 => 'Open hunt', 41 => 'Officer', 42 => '', 43 => ''] as $kind => $detail) {
            $this->own('guild_log', ['id' => $kind, 'guild_id' => 7, 'happened_at' => '2026-12-29 10:00:00', 'kind' => $kind, 'who' => 'Rose Chief', 'whom' => $kind > 41 ? 'Rose Bud' : '', 'detail' => $detail]);
        }
        $this->get(route('guilds.events', 'Rose Guard'))->assertOk()->assertSeeInOrder(['ligou a promoção automática de Rose Bud', 'desligou a promoção automática de Rose Bud', 'promovido automaticamente para Officer', 'cancelou o evento Open hunt',
            'mudou o evento Open hunt', 'anunciou o evento Open hunt', 'mudou a promoção automática do cargo Officer'])->assertDontSee('Mudança na guilda.');
    }

    public function test_every_way_to_change_a_guild_is_closed(): void
    {
        $this->actingAs($this->leader);
        $before = DB::connection('canary')->table('kinetix.guild_members')->get();
        $page = route('guilds.show', 'Rose Guard');

        $this->get(route('guilds.create'))->assertRedirect(route('guilds'));
        $this->post(route('guilds.store'), ['name' => 'New One', 'leader' => 1, 'password' => 'secret'])->assertRedirect(route('guilds'));
        foreach (['guilds.manage', 'guilds.applications'] as $route) {
            $this->get(route($route, 'Rose Guard'))->assertRedirect($page);
        }
        foreach (['guilds.apply', 'guilds.leave', 'guilds.invites.store', 'guilds.wars.store', 'guilds.leader.transfer', 'guilds.applications.toggle', 'guilds.logo.store'] as $route) {
            $this->post(route($route, 'Rose Guard'))->assertRedirect($page)->assertSessionHas('toast');
        }
        foreach (['accept', 'decline', 'cancel', 'surrender'] as $answer) {
            $this->post(route("guilds.wars.{$answer}", ['Rose Guard', 1]))->assertRedirect($page);
        }
        $this->delete(route('guilds.destroy', 'Rose Guard'), ['password' => 'secret'])->assertRedirect($page);

        $this->assertEquals($before, DB::connection('canary')->table('kinetix.guild_members')->get());
        $this->assertSame(0, DB::connection('canary')->table('guilds')->count());
    }

    public function test_guild_that_lacks_someone_says_until_when(): void
    {
        $this->get(route('guilds.show', 'Green Guard'))->assertOk()->assertSee('Guilda em formação')->assertSee('31/12/2026');

        DB::connection('canary')->table('kinetix.guild_members')->where('guild_id', 7)->update(['rank_id' => 72]);
        $this->get(route('guilds.show', 'Rose Guard'))->assertOk()->assertSee('A guilda está sem líder');
    }

    public function test_wars_show_fees_and_how_they_ended(): void
    {
        $between = ['guild_id' => 7, 'enemy_id' => 8, 'guild_name' => 'Rose Guard', 'enemy_name' => 'Green Guard'];
        $this->own('guild_wars', ['id' => 1, 'started_at' => '2026-12-28 10:00:00', 'ends_at' => '2027-01-04 10:00:00', 'guild_fee' => 5000, 'enemy_fee' => 1000, 'comment' => 'For the hill'] + $between);
        $this->own('guild_wars', ['id' => 2, 'started_at' => '2026-12-05 10:00:00', 'ends_at' => '2026-12-06 10:00:00', 'outcome' => 3, 'winner_id' => 8, 'prize' => 777] + $between);
        $this->own('guild_wars', ['id' => 3, 'started_at' => '2026-12-05 10:00:00', 'ends_at' => '2026-12-06 10:00:00', 'outcome' => 2] + $between);
        $this->own('guild_wars', ['id' => 4, 'outcome' => 5] + $between);
        $this->own('guild_wars', ['id' => 5, 'outcome' => 4] + $between);
        $this->own('guild_wars', ['id' => 6, 'is_accepted' => 1, 'comment' => 'Not yet public'] + $between);
        $this->own('guild_war_kills', ['id' => 1, 'war_id' => 1, 'guild_id' => 7, 'killer' => 'Rose Chief', 'victim' => 'Green Chief', 'killed_at' => '2026-12-28 12:00:00']);

        $wars = GuildWars::list(fn ($q) => $q)->keyBy('id');
        $this->assertSame([1 => 1, 2 => 4, 3 => 4, 4 => 2, 5 => 3, 6 => 0], $wars->map(fn ($war) => $war->status)->sortKeys()->all());
        $this->assertSame(['Green Guard', 'Rose Guard', null], [$wars[2]->winner, $wars[2]->surrendered, $wars[3]->winner]);
        $this->assertSame([1, 0], [$wars[1]->kills1, $wars[1]->kills2]);

        $this->get(route('guild-wars'))->assertOk()->assertSee('For the hill')->assertSee('5.000')->assertSee('por rendição de Rose Guard')->assertSee('777')->assertSee('Empate.')
            ->assertDontSee('Not yet public');
        $this->get(route('guild-wars.show', 1))->assertOk()->assertSee('Rose Chief')->assertSee('Green Chief');
        $this->get(route('guilds.wars', 'Rose Guard'))->assertOk()->assertDontSee('Not yet public')->assertDontSee('Declarar Guerra');
        $this->actingAs($this->leader)->get(route('guilds.wars', 'Rose Guard'))->assertOk()
            ->assertSee('Not yet public')->assertSee('começa no próximo server save')->assertDontSee('Declarar Guerra')->assertDontSee('Render-se');
    }

    public function test_invitations_are_shown_and_answered_in_the_game(): void
    {
        $this->own('guild_invitations', ['character_id' => $this->ids['Lone Wolf'], 'guild_id' => 7, 'invited_at' => '2026-12-28 12:00:00']);

        $this->get(route('guilds.show', 'Rose Guard'))->assertOk()->assertSee('Lone Wolf')->assertSee('28/12/2026');
        $this->actingAs($this->outsider)->get(route('account'))->assertOk()
            ->assertSee('Convites de Guilda')->assertSee('Responda dentro do jogo')->assertDontSee('invites/'.$this->ids['Lone Wolf'].'/accept');
    }

    public function test_character_and_deaths_know_the_guild(): void
    {
        $this->own('character_falls', ['character_id' => $this->ids['Rose Chief'], 'position' => 1, 'fell_at' => 1766900000, 'level' => 99, 'fell_by' => 'a rat']);

        $this->get(route('characters', ['name' => 'Rose Chief']))->assertOk()->assertSee('Rose Guard');
        $this->get(route('deaths', ['guild' => 7]))->assertOk()->assertSee('Rose Chief');
        $this->get(route('deaths', ['guild' => 8]))->assertOk()->assertDontSee('a rat');
    }

    public function test_staff_sees_the_guild_and_has_no_way_to_change_it(): void
    {
        config(['ot.admin.require_two_factor' => false]);
        $staff = $this->account('admin');
        StaffMember::create(['account_id' => $staff->id, 'role' => StaffRole::Admin]);
        $this->own('guild_log', ['id' => 1, 'guild_id' => 7, 'happened_at' => '2026-12-28 23:30:00', 'kind' => 1, 'who' => 'Rose Chief']);
        $this->own('houses', ['id' => 99, 'owner_id' => 0, 'guild_id' => 7]);

        foreach ([['sort' => 'members'], ['sort' => 'created', 'dir' => 'desc'], ['locked' => 1]] as $filter) {
            $this->actingAs($staff)->get(route('admin.guilds', $filter))->assertOk();
        }
        $this->get(route('admin.guilds', ['search' => 'rose']))->assertOk()->assertSee('Rose Chief')->assertSee('Emblema')->assertDontSee('Green Guard');
        $this->get(route('admin.guilds.show', 7))->assertOk()
            ->assertSee('Secret meeting at dawn')->assertSee('We guard the roses.')->assertSee('Rose Chief fundou a guilda.')
            ->assertSee('mudam só dentro do jogo')->assertDontSee('Dissolver guilda')->assertDontSee('Travar perfil');
        $this->post(route('admin.guilds.dissolve', 7), ['reason' => 'Nome ofensivo'])->assertRedirect(route('admin.guilds'));
        $this->assertSame(2, DB::connection('canary')->table('kinetix.guilds')->count());
    }

    /** Como no oficial, o líder pode ser excluído: os vice-líderes elegem outro. */
    public function test_leader_can_be_deleted(): void
    {
        $this->assertNull(Guilds::ledBy([$this->ids['Rose Chief']]));
        CharacterDeletion::create(['player_id' => $this->ids['Rose Chief'], 'account_id' => $this->leader->id, 'delete_at' => now()->subMinute()]);
        $this->assertSame(1, CharacterDeletion::processDue());
    }

    /** Os mesmos números do cliente (Outfit::getColor) e do mesmo jeito que ele divide o escudo. */
    public function test_emblem_is_drawn_like_in_the_client(): void
    {
        $this->assertSame('rgb(255,255,255)', GuildEmblem::color(0));
        $this->assertSame('rgb(255,0,0)', GuildEmblem::color(94));
        $this->assertSame('rgb(0,0,255)', GuildEmblem::color(88));
        $this->assertSame('rgb(36,36,36)', GuildEmblem::color(114));
        $this->assertNull(GuildEmblem::field(0));
        $this->assertNull(GuildEmblem::field(21 << 24));
        $field = GuildEmblem::field((20 << 24) | (94 << 8) | 1);
        $this->assertSame('background: rgb(255,255,255)', $field['ground']);
        $this->assertSame('background: rgb(255,0,0); mask-position: 100% 0; mask-size: 2000% 100%', $field['pattern']);
        $this->assertSame(['gd-symbol', 'gd-symbol', 'gd-symbol gd-figure', 'gd-symbol gd-figure', null, null],
            array_map(fn (int $symbol) => GuildEmblem::symbol($symbol)['class'] ?? null, [1, 32, 33, 46, 47, 0]));
        $this->assertSame('background-position: 100% 0; background-size: 1400% 100%', GuildEmblem::symbol(46)['style']);
    }
}
