<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\ItemRestore;
use App\Models\StaffMember;
use App\Support\Economy;
use App\Support\GameWorld;
use App\Support\ItemBackup;
use App\Support\ItemSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Painel da equipe com o mundo no banco do Kinetix: casas, economia, busca e cópias de itens. */
class StaffPanelKinetixTest extends TestCase
{
    use RefreshDatabase;

    /** Só as colunas que o painel lê (crates/kinetix-db/migrations do servidor). */
    private const TABLES = [
        'characters' => 'id, name, vocation, sex, experience, town_id default 1, look default 128, look_head default 0, look_body default 0, look_legs default 0, look_feet default 0, look_addons default 0, last_login_at, last_logout_at',
        'character_banks' => 'character_id, balance',
        'character_stash' => 'character_id, type_id, amount',
        'items' => 'id, character_id, house_id, container_id, kept_in, position default 0, type_id, count default 1, attributes',
        'market_offers' => 'character_id, sells, type_id',
        'market_deals' => 'character_id, at, sells, type_id, amount, price, ended',
        'houses' => 'id, owner_id, guild_id, paid_until default 0, warnings default 0, due default 0, offer_by, offer_price default 0, offer_accepted default 0',
        'guilds' => 'id, name',
        'server_runs' => 'id, started_at',
        'world_data' => 'name, value',
    ];

    private const ARMOR = 3366;

    private const COIN = 3031;

    private const RING = 3051;

    private string $folder;

    private Account $owner;

    private int $knight;

    private int $friend;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/kinetix-painel-'.uniqid();
        File::makeDirectory("{$this->folder}/data/world", 0755, true);
        File::makeDirectory("{$this->folder}/data/items");
        File::put("{$this->folder}/config.toml", "[world]\n[data]\nfolder = \"data\"\nmap = [\"cidade.otbm\"] # o mapa\n");
        File::put("{$this->folder}/data/settings.toml", "houseLoseAfterInactivity = 30\n");
        File::put("{$this->folder}/data/world/cidade-house.xml", <<<'XML'
            <houses>
                <house name="Harbour Place 1" houseid="1" townid="8" rent="50000" size="40" beds="1" />
                <house name="Old Lighthouse" houseid="2" townid="8" rent="90000" size="90" beds="2" />
                <house name="Empty Flat" houseid="3" townid="9" rent="20000" size="12" beds="1" />
                <house name="Warriors Hall" houseid="4" townid="9" rent="500000" size="300" beds="9" guildhall="true" />
            </houses>
            XML);
        File::put("{$this->folder}/data/items/items.xml", <<<'XML'
            <items>
                <item id="3366" name="magic plate armor"/>
                <item id="3031" name="gold coin"/>
                <item id="3051" name="energy ring"><attribute key="charges" value="50"/></item>
                <item id="2874" name="vial"><attribute key="primarytype" value="fluid containers"/></item>
            </items>
            XML);
        config([
            'ot.admin.require_two_factor' => false, 'ot.client.canary_config' => '',
            'ot.worlds.database' => 'kinetix', 'ot.worlds.kinetix_config' => "{$this->folder}/config.toml",
        ]);

        $db = DB::connection('canary');
        if (! collect($db->select('PRAGMA database_list'))->contains('name', 'kinetix')) {
            $db->getPdo()->exec("ATTACH ':memory:' AS kinetix");
        }
        $db->getPdo()->sqliteCreateFunction('POW', fn ($x, $y) => (float) $x ** (float) $y, 2);
        $db->getPdo()->sqliteCreateFunction('SQRT', fn ($x) => sqrt((float) $x), 1);
        $db->getPdo()->sqliteCreateFunction('FLOOR', fn ($x) => (int) floor((float) $x), 1);
        foreach (self::TABLES as $table => $columns) {
            $db->statement("CREATE TABLE kinetix.{$table} ({$columns})");
        }

        $this->owner = $this->account('dono');
        $this->knight = $this->character($this->owner, 'Rust Knight', now()->subDay()->timestamp);
        $this->friend = $this->character($this->account('amigo'), 'Moss Druid', now()->subDays(27)->timestamp);
        $this->own('world_data', ['name' => 'map.towns', 'value' => '{"8": "Thais", "9": "Venore"}']);
        $this->own('server_runs', ['id' => 1, 'started_at' => gmdate('Y-m-d H:i:s')]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function account(string $name, ?StaffRole $role = null): Account
    {
        $account = Account::create(['name' => $name, 'email' => "{$name}@example.com", 'password' => sha1('x'), 'creation' => time()]);
        if ($role) {
            StaffMember::create(['account_id' => $account->id, 'role' => $role]);
        }

        return $account;
    }

    private function character(Account $account, string $name, int $lastLogin): int
    {
        $id = (int) DB::connection('canary')->table('players')->insertGetId([
            'name' => $name, 'account_id' => $account->id, 'level' => 8, 'vocation' => 4, 'deletion' => 0, 'conditions' => '', 'balance' => 7,
        ]);
        $this->own('characters', ['id' => $id, 'name' => $name, 'vocation' => 8, 'sex' => 1, 'experience' => 15_694_800, 'last_login_at' => gmdate('Y-m-d H:i:s', $lastLogin)]);

        return $id;
    }

    /** @param  array<string, mixed>  $row */
    private function own(string $table, array $row): void
    {
        DB::connection('canary')->table("kinetix.{$table}")->insert($row);
    }

    /** @param  array<string, mixed>  $extra */
    private function item(int $id, int $type, array $extra = []): void
    {
        $this->own('items', $extra + ['id' => $id, 'type_id' => $type, 'character_id' => $this->knight]);
    }

    private function player(): object
    {
        return DB::connection('canary')->table('players')->where('id', $this->knight)->first();
    }

    public function test_houses_come_from_the_map_and_from_the_world(): void
    {
        $this->own('guilds', ['id' => 5, 'name' => 'Os Antigos']);
        $this->own('houses', ['id' => 1, 'owner_id' => $this->knight, 'warnings' => 2, 'paid_until' => time()]);
        $this->own('houses', ['id' => 2, 'owner_id' => $this->friend, 'offer_by' => $this->knight, 'offer_price' => 1234567, 'due' => time() + 86400]);
        $this->own('houses', ['id' => 3, 'offer_by' => $this->friend, 'offer_price' => 90000, 'due' => time() + 3600]);
        $this->own('houses', ['id' => 4, 'owner_id' => $this->friend, 'guild_id' => 5]);
        $this->actingAs($this->account('gm', StaffRole::GameMaster));

        $this->get(route('admin.houses'))->assertOk()
            ->assertSeeInOrder(['Empty Flat', 'Harbour Place 1', 'Old Lighthouse', 'Warriors Hall'])
            ->assertSee('Rust Knight')->assertSee('Thais')->assertSee('2 aviso(s) de atraso')->assertSee('/owner');
        foreach ([
            [['filter' => 'warnings'], 'Harbour Place 1', 'Old Lighthouse'],
            [['filter' => 'auction'], 'Lance de Moss Druid', 'Harbour Place 1'],
            [['filter' => 'pending'], 'Oferecida a outro', 'Harbour Place 1'],
            // A guildhall do mesmo dono não se perde por ausência.
            [['filter' => 'inactive'], 'Old Lighthouse', 'Warriors Hall'],
            [['town' => 9], 'Empty Flat', 'Old Lighthouse'],
            [['search' => 'rust'], 'Harbour Place 1', 'Old Lighthouse'],
        ] as [$query, $seen, $hidden]) {
            $this->get(route('admin.houses', $query))->assertOk()->assertSee($seen)->assertDontSee($hidden);
        }
        $this->get(route('admin.houses', ['sort' => 'size', 'dir' => 'desc']))->assertSeeInOrder(['Warriors Hall', 'Old Lighthouse', 'Empty Flat']);

        $this->get(route('admin.houses.show', 2))->assertOk()->assertSee('Oferecida a Rust Knight', false)->assertSee('1.234.567')
            ->assertSee('Perde a casa se ficar mais 3 dia(s) sem entrar')->assertDontSee('Marcar despejo');
        $this->get(route('admin.houses.show', 4))->assertOk()->assertSee('Os Antigos');
        $this->get(route('admin.houses.show', 99))->assertNotFound();
        $this->post(route('admin.houses.evict', 1), ['reason' => 'Trapando jogadores'])->assertForbidden();
        $this->assertSame('Harbour Place 1', GameWorld::houseOf($this->knight));
    }

    public function test_days_away_count_from_the_reopening_of_the_world(): void
    {
        $this->own('houses', ['id' => 2, 'owner_id' => $this->friend]);
        $this->own('world_data', ['name' => 'houses.reopened', 'value' => (string) now()->subDays(5)->timestamp]);
        $this->actingAs($this->account('gm', StaffRole::GameMaster));

        $this->get(route('admin.houses.show', 2))->assertSee('Perde a casa se ficar mais 25 dia(s) sem entrar');
    }

    public function test_economy_reads_gold_and_market_of_the_world(): void
    {
        $this->own('character_banks', ['character_id' => $this->knight, 'balance' => 987654]);
        // Uma linha por lado: a venda conta uma vez. Cancelada e vencida não contam.
        foreach ([2, 3, 0, 1] as $ended) {
            $this->own('market_deals', ['character_id' => $this->knight, 'at' => now()->subDay()->timestamp, 'sells' => 1, 'type_id' => self::ARMOR, 'amount' => 2, 'price' => 5000, 'ended' => $ended]);
        }

        $gold = Economy::gold();
        $this->assertSame([987654, 1, 'Rust Knight'], [$gold['total'], $gold['holders'], $gold['top'][0]->name]);
        $market = Economy::market();
        $this->assertSame([1, 10000, 'magic plate armor'], [$market['trades'], $market['volume'], $market['top'][0]['name']]);
        $this->actingAs($this->account('admin', StaffRole::Admin))->get(route('admin.economy'))->assertOk()->assertSee('987.654')->assertSee('magic plate armor');
    }

    public function test_item_search_finds_the_place_of_what_is_inside_other_items(): void
    {
        $this->item(1, 2854, ['position' => 3]);
        $this->item(2, 2854, ['container_id' => 1]);
        $this->item(3, self::COIN, ['container_id' => 2, 'count' => 100]);
        $this->item(4, 2854, ['kept_in' => 4]);
        $this->item(5, self::COIN, ['container_id' => 4, 'count' => 60]);
        $this->item(6, self::COIN, ['kept_in' => 100, 'count' => 5]);
        $this->item(7, self::COIN, ['kept_in' => 101, 'count' => 9]);
        $this->item(8, self::COIN, ['character_id' => null, 'house_id' => 1, 'count' => 50]);
        $this->own('character_stash', ['character_id' => $this->friend, 'type_id' => self::COIN, 'amount' => 1000]);

        $found = ItemSearch::holders([self::COIN]);
        $this->assertSame(['equipment' => 100, 'depot' => 60, 'inbox' => 5, 'stash' => 1000], $found['places']);
        $this->assertSame([['Moss Druid', 100, 1000], ['Rust Knight', 100, 165]], array_map(fn ($h) => [$h['name'], $h['level'], $h['total']], $found['holders']));
        $this->actingAs($this->account('gm', StaffRole::GameMaster))->get(route('admin.items', ['q' => 'gold coin']))->assertOk()->assertSee('Rust Knight');
    }

    public function test_copies_compare_with_the_items_of_the_world(): void
    {
        $this->item(1, self::ARMOR, ['position' => 4, 'attributes' => '{"tier": 2}']);
        $this->item(2, self::COIN, ['kept_in' => 1, 'count' => 100]);
        $this->item(3, self::COIN, ['kept_in' => 1]);
        $this->item(4, self::RING, ['position' => 9, 'count' => 50]);
        $this->item(5, 2874, ['kept_in' => 100, 'count' => 10]);
        $this->item(6, self::ARMOR, ['kept_in' => 1, 'attributes' => '{"store_time": 1}']);
        $this->item(7, 2854, ['position' => 11]);
        $this->item(8, self::ARMOR, ['container_id' => 7]);

        $copy = ItemBackup::capture($this->player());
        $this->assertSame(5, $copy->items);
        $this->assertSame($copy->id, ItemBackup::capture($this->player())->id);
        $this->assertSame([], ItemBackup::missing($copy));

        // O anel gastou, a armadura perdeu o tier e mudou de lugar: continuam lá. Faltam 41 moedas e o vial.
        $items = fn (int $id) => DB::connection('canary')->table('kinetix.items')->where('id', $id);
        $items(1)->update(['attributes' => null, 'kept_in' => 1]);
        $items(4)->update(['count' => 3]);
        $items(2)->update(['count' => 60]);
        $items(3)->delete();
        $items(5)->delete();
        $this->assertSame([['vial', 1], ['gold coin', 41]], array_map(fn ($l) => [$l['name'], $l['missing']], ItemBackup::missing($copy)));

        $other = $this->character($this->owner, 'Second One', time());
        $this->item(20, 2874, ['character_id' => $other]);
        $this->own('market_offers', ['character_id' => $this->knight, 'sells' => 1, 'type_id' => self::COIN]);
        $this->assertSame([2874 => ['Second One'], self::COIN => ['à venda no market']], ItemBackup::elsewhere($this->player(), [2874, self::COIN]));
    }

    public function test_the_panel_gives_nothing_back_nor_moves_anyone(): void
    {
        $this->item(1, self::ARMOR, ['position' => 4]);
        $copy = ItemBackup::capture($this->player());
        DB::connection('canary')->table('kinetix.items')->delete();
        DB::connection('canary')->table('towns')->insert(['id' => 8, 'name' => 'Thais', 'posx' => 100, 'posy' => 100, 'posz' => 7]);
        $this->actingAs($this->account('support', StaffRole::Support));
        $at = [$this->owner->id, $this->knight];

        $this->get(route('admin.players.items.show', [...$at, $copy->id]))->assertOk()->assertSee('magic plate armor')
            ->assertSee('só o servidor do jogo entrega itens')->assertDontSee('Fica no log de auditoria');
        $this->post(route('admin.players.items.restore', [...$at, $copy->id]), ['items' => ['p0' => 1], 'amounts' => ['p0' => 1], 'reason' => 'Ticket #123, conta invadida'])
            ->assertSessionHasErrors('items');
        $this->assertSame([0, 0], [ItemRestore::count(), DB::connection('canary')->table('player_inboxitems')->count()]);

        $this->get(route('admin.players.show', ['account' => $this->owner->id, 'tab' => 'support']))->assertOk()->assertDontSee('Levar ao templo');
        $before = $this->player()->posx;
        $this->post(route('admin.players.support.temple', $at), ['support_reason' => 'Preso', 'town_id' => 8])
            ->assertSessionHas('status', 'Neste mundo, só o servidor do jogo muda a posição de um personagem.');
        $this->assertSame($before, $this->player()->posx);
    }
}
