<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Support\Bazaar;
use App\Support\KinetixBazaarCharacter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Char Bazaar com o mundo no banco do Kinetix (ot.worlds.database). */
class BazaarKinetixTest extends TestCase
{
    use RefreshDatabase;

    /** Só as colunas que o site lê (crates/kinetix-db/migrations do servidor). */
    private const TABLES = [
        'characters' => 'id, vocation, sex, experience, town_id default 1, look default 128, look_head default 0, look_body default 0, look_legs default 0, look_feet default 0, look_addons default 0, charm_points default 0, charm_echoes default 0, charm_expansion default 0, prey_cards default 0, third_prey default 0, dust default 0, dust_limit default 100, wheel_scrolls default 0',
        'character_skills' => 'character_id, skill, level, tries',
        'character_blessings' => 'character_id, blessing, amount',
        'character_banks' => 'character_id, balance',
        'character_scores' => 'character_id, ranking, points',
        'character_data' => 'character_id, name, value',
        'character_outfits' => 'character_id, look, addons',
        'character_companions' => 'character_id, kind, companion',
        'character_stash' => 'character_id, type_id, amount',
        'character_hunts' => 'character_id, race, kills, mastered default 0',
        'character_charms' => 'character_id, charm, tier',
        'character_weapons' => 'character_id, type_id, experience',
        'character_weapon_perks' => 'character_id, type_id, level',
        'character_wheel' => 'character_id, slice, points',
        'character_gems' => 'character_id, number, quality, first_mod, second_mod, supreme_mod, vessel',
        'character_mods' => 'character_id, is_supreme, number, grade',
        'items' => 'id, character_id, container_id, kept_in, position, type_id, count, attributes',
    ];

    private int $player;

    private int $auction;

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
        $db->getPdo()->sqliteCreateFunction('FLOOR', fn ($x) => (int) floor((float) $x), 1);
        foreach (self::TABLES as $table => $columns) {
            $db->statement("CREATE TABLE kinetix.{$table} ({$columns})");
        }

        // Para o site é um knight novo de nível 8; no jogo, um knight de nível 100.
        $seller = Account::create(['name' => 'seller', 'email' => 'seller@example.com', 'password' => sha1('x'), 'creation' => time()]);
        $this->player = $db->table('players')->insertGetId([
            'name' => 'Rust Knight', 'account_id' => $seller->id, 'level' => 8, 'vocation' => 4, 'sex' => 1, 'deletion' => 0, 'conditions' => '',
        ]);
        $this->auction = (int) $db->table('character_auctions')->insertGetId([
            'player_id' => $this->player, 'seller_account_id' => $seller->id, 'status' => 1, 'start_bid' => 100, 'current_bid' => 0,
            'fee' => 50, 'commission_percent' => 12, 'created_at' => time(), 'start_at' => time() - 3600, 'end_at' => time() + 7200,
        ]);
        $this->own('characters', ['id' => $this->player, 'vocation' => 8, 'sex' => 1, 'experience' => 15_694_800, 'charm_points' => 1000, 'wheel_scrolls' => 0b10]);
        $this->own('character_skills', ['skill' => 3, 'level' => 95, 'tries' => 0]);
    }

    /** @param  array<string, mixed>  $row */
    private function own(string $table, array $row): void
    {
        DB::connection('canary')->table("kinetix.{$table}")->insert($table === 'characters' ? $row : ['character_id' => $this->player] + $row);
    }

    private function item(int $id, int $type, int $count = 1, ?int $container = null, ?int $keptIn = null, int $position = 0, ?array $attributes = null): void
    {
        $this->own('items', ['id' => $id, 'type_id' => $type, 'count' => $count, 'container_id' => $container, 'kept_in' => $keptIn,
            'position' => $position, 'attributes' => $attributes ? json_encode($attributes) : null]);
    }

    private function tab(string $tab, array $query = []): TestResponse
    {
        return $this->get(route('bazaar.show', ['auction' => $this->auction, 'tab' => $tab] + $query))->assertOk();
    }

    public function test_level_comes_from_the_experience(): void
    {
        foreach ([1, 2, 8, 9, 100, 999, 2500] as $level) {
            $needed = intdiv(50 * ($level ** 3 - 6 * $level ** 2 + 17 * $level - 12), 3);
            foreach ([[$needed, $level], [$needed - 1, $level - 1]] as [$experience, $expected]) {
                if ($experience < 0) {
                    continue;
                }
                $this->assertSame($expected, KinetixBazaarCharacter::levelFor($experience));
                DB::connection('canary')->table('kinetix.characters')->update(['experience' => $experience]);
                $this->assertSame($expected, (int) Bazaar::query()->first()->level);
            }
        }
    }

    public function test_search_uses_the_data_of_the_game(): void
    {
        $this->own('character_scores', ['ranking' => 14, 'points' => 70]);
        $this->own('character_scores', ['ranking' => 1, 'points' => 9999]);
        $this->item(1, 3288);
        $this->item(2, 23398, attributes: ['custom.unWrapId' => 3081]);
        config(['ot.client.canary_config' => $this->serverFiles()]);

        foreach ([
            ['level_min' => 100, 'level_max' => 100], ['vocation' => 4], ['skill' => 'sword', 'skill_min' => 95], ['boss_min' => 70, 'boss_max' => 70],
            ['charm_min' => 1000], ['search' => 'magic sword', 'search_by' => 'item'], ['search' => 'stone skin amulet', 'search_by' => 'item'], ['search' => 'rust'], ['sort' => 'level'],
        ] as $filter) {
            $this->get(route('bazaar', $filter))->assertOk()->assertSee('Rust Knight');
        }
        foreach ([
            ['level_max' => 99], ['skill' => 'sword', 'skill_min' => 96], ['boss_min' => 71], ['charm_min' => 1001], ['search' => 'gold coin', 'search_by' => 'item'],
        ] as $filter) {
            $this->get(route('bazaar', $filter))->assertOk()->assertDontSee('Rust Knight');
        }
    }

    public function test_who_never_entered_the_world_is_shown_as_the_website_knows(): void
    {
        DB::connection('canary')->table('kinetix.characters')->delete();

        $this->get(route('bazaar', ['level_min' => 8, 'level_max' => 8]))->assertOk()->assertSee('Rust Knight');
        $this->tab('general')->assertSee('Pontos de Vida');
    }

    public function test_general_tab_works_out_what_the_game_does_not_keep(): void
    {
        $this->own('character_banks', ['balance' => 5000]);
        $this->item(1, 3043, 2, position: 3);
        $this->own('character_wheel', ['slice' => 1, 'points' => 30]);
        $this->own('character_wheel', ['slice' => 2, 'points' => 12]);
        $this->own('character_data', ['name' => 'daily-reward.streak', 'value' => '9']);
        $this->own('character_data', ['name' => 'task.points', 'value' => '345']);
        $this->own('character_data', ['name' => 'achievements.points', 'value' => '77']);
        $this->own('character_blessings', ['blessing' => 2, 'amount' => 1]);

        // Nível 100: 150 + 7 × 5 + 92 × 15 de vida; 50 pontos de Wheel do nível e 5 do scroll básico.
        $this->tab('general')->assertSee('1.565')->assertSee('15.694.800')->assertSee('25.000')->assertSee('1/8')
            ->assertSeeInOrder(['Sequência de Recompensa Diária', '9', 'Pontos de Hunting Task', '345', 'Pontos de Wheel', '42/55']);
        $this->tab('blessings')->assertSee('Wisdom of Solitude')->assertDontSee('Twist of Fate');
    }

    public function test_items_leave_out_the_reward_chest_and_count_charged_ones_once(): void
    {
        config(['ot.client.canary_config' => $this->serverFiles()]);
        $this->item(1, 2854, position: 3);
        $this->item(2, 3031, 40, container: 1);
        $this->item(3, 3081, 200, container: 1);
        $this->item(4, 23396, position: 11);
        $this->item(5, 2853, container: 4);
        $this->item(6, 3035, 150, container: 5);
        $this->item(7, 2852, keptIn: 101);
        $this->item(8, 3388, container: 7);
        $this->item(9, 3288, keptIn: 100);
        // Móvel no pacote: conta como o que tem dentro.
        $this->item(10, 23398, container: 5, attributes: ['custom.unWrapId' => 2853]);
        $this->item(11, 23398, container: 5, attributes: ['custom.unWrapId' => -1]);
        $this->own('character_stash', ['type_id' => 3031, 'amount' => 60]);

        $page = $this->tab('items');
        $page->assertSee('Total de itens únicos: <strong class="text-ink">4</strong>', false)
            ->assertSee('Total de itens da store inbox: <strong class="text-ink">3</strong>', false)
            ->assertSee('magic sword')->assertDontSee('Item #3388')->assertDontSee('Item #23396');
        $items = KinetixBazaarCharacter::find('kinetix', DB::connection('canary')->table('players')->find($this->player))->items();
        $this->assertSame([2854 => 1, 3031 => 100, 3081 => 1, 3288 => 1], collect($items['items'])->sortKeys()->all());
        $this->assertSame([2853 => 2, 3035 => 150, 23398 => 1], collect($items['store_inbox'])->sortKeys()->all());
    }

    public function test_other_tabs_read_the_tables_of_the_world(): void
    {
        config(['ot.client.canary_config' => $this->serverFiles()]);
        $this->own('character_outfits', ['look' => 999, 'addons' => 3]);
        $this->own('character_companions', ['kind' => 1, 'companion' => 7]);
        $this->own('character_companions', ['kind' => 2, 'companion' => 994]);
        $this->own('character_charms', ['charm' => 0, 'tier' => 2]);
        $this->own('character_hunts', ['race' => 21, 'kills' => 300, 'mastered' => 1]);
        $this->own('character_data', ['name' => 'titles.unlocked.Legend of the Club', 'value' => '1796518011']);
        $this->own('character_data', ['name' => 'achievements.unlocked.Allowance Collector', 'value' => '1796518011']);
        $this->own('character_data', ['name' => 'hireling-skills.banker', 'value' => 'true']);
        $this->own('character_data', ['name' => 'task-board.general.bounty-points', 'value' => '114']);
        $this->item(1, 29432, keptIn: 1, attributes: ['hireling.name' => 'Bob', 'hireling.male' => true]);
        $this->own('character_weapons', ['type_id' => 3288, 'experience' => 90_000_000]);
        $this->own('character_weapons', ['type_id' => 3264, 'experience' => 30_000]);
        $this->own('character_weapon_perks', ['type_id' => 3264, 'level' => 0]);
        $this->own('character_gems', ['number' => 1, 'quality' => 0, 'first_mod' => 3, 'second_mod' => 0, 'supreme_mod' => 0, 'vessel' => 1]);

        $this->tab('cosmetics')->assertSee('Outfit #999')->assertSee('Addons 1 e 2')->assertSee('Montaria #7')->assertSee('Familiar #994');
        // Wound grau 2 custou 240 + 360 dos 1.000 pontos e deu 50 + 100 echoes.
        $this->tab('charms')->assertSeeInOrder(['600', 'Major', 'Wound', '2']);
        $this->tab('general')->assertSeeInOrder(['Charm Points Disponíveis', '400', 'Charm Points Gastos', '600', 'Minor Charm Echoes Disponíveis', '150']);
        $this->tab('bestiary')->assertSeeInOrder(['Rat', '300']);
        $this->tab('mastery')->assertSee('Rat');
        $this->tab('titles')->assertSee('Legend of the Club');
        $this->tab('achievements')->assertSee('Allowance Collector');
        $this->tab('hirelings')->assertSee('Bob')->assertSee('Masculino')->assertSee('Banker');
        $this->tab('bounty')->assertSee('114');
        $this->tab('proficiency')->assertSeeInOrder(['magic sword', '7', '90.000.000', 'sim', '0', 'Item #3264', '2', '30.000', 'não', '1']);
        $this->tab('gems')->assertSee('Lesser')->assertSee('Ativa');
    }

    /** Pasta de servidor com o mínimo de nomes. */
    private function serverFiles(): string
    {
        $root = sys_get_temp_dir().'/bazaar-kinetix-'.uniqid();
        mkdir("{$root}/data/items", 0777, true);
        mkdir("{$root}/data/scripts/systems", 0777, true);
        mkdir("{$root}/data-otservbr-global/monster/vermin", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        file_put_contents("{$root}/data/items/items.xml", '<items><item id="3288" name="magic sword"/><item id="3031" name="gold coin"/><item id="3081" name="stone skin amulet"><attribute key="charges" value="5"/></item></items>');
        file_put_contents("{$root}/data/scripts/systems/bestiary_charms.lua", "local charms = {\n\t[0] = {\n\t\tname = \"Wound\",\n\t\tpoints = { 240, 360, 1200 },\n\t},\n}\n");
        file_put_contents("{$root}/data-otservbr-global/monster/vermin/rat.lua", "local mType = Game.createMonsterType(\"Rat\")\nmonster.raceId = 21\nmonster.Bestiary = {\n\ttoKill = 250,\n}\n");
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($root));

        return "{$root}/config.lua";
    }
}
