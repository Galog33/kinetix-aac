<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Personagem do Char Bazaar lido do banco do mundo no Kinetix (`World::$database`), que fica no mesmo MySQL
 * das contas. O site só lê: quem grava essas tabelas é o servidor do jogo.
 */
class KinetixBazaarCharacter implements BazaarCharacter
{
    /** Skill no Kinetix (character_skills.skill) => coluna de players. */
    private const SKILLS = [1 => 'fist', 2 => 'club', 3 => 'sword', 4 => 'axe', 5 => 'dist', 6 => 'shielding', 7 => 'fishing'];

    private const STORE_INBOX_SLOT = 11;

    /** items.kept_in do baú de recompensas, que não entra na lista (nem na janela do client). */
    private const REWARD_CHEST = 101;

    private const HIRELING_LAMP = 29432;

    private const DECORATION_KIT = 23398;

    /** Móvel guardado num pacote de decoração: o pacote anota o tipo do que tem dentro, e é esse que se mostra. */
    private const PACKED_TYPE = 'attributes->custom.unWrapId as packed_type';

    /** Echoes que cada grau de um charm Major dá. */
    private const ECHOES_PER_TIER = [50, 100, 200];

    /** Scrolls da Wheel, na ordem dos bits de characters.wheel_scrolls. */
    private const SCROLLS = ['abridged', 'basic', 'revised', 'extended', 'advanced'];

    /** Vida, mana e capacidade por nível depois do 8 (os níveis até lá dão 5, 5 e 10), por vocação base. */
    private const GAINS = [1 => [5, 30, 10], 2 => [5, 30, 10], 3 => [10, 15, 20], 4 => [15, 5, 25], 9 => [10, 10, 25]];

    private int $id;

    private object $player;

    /** @var array<string, mixed>|null */
    private ?array $data = null;

    private function __construct(private readonly string $database, private readonly object $character, object $player)
    {
        $this->id = (int) $character->id;
        $this->player = $this->describe($player);
    }

    /** null se o personagem nunca entrou neste mundo: só o site o conhece. */
    public static function find(string $database, object $player): ?self
    {
        $character = DB::connection('canary')->table("{$database}.characters")->where('id', $player->id)->first();

        return $character ? new self($database, $character, $player) : null;
    }

    /** O registro do site com o que o jogo sabe por cima. */
    private function describe(object $player): object
    {
        $level = self::levelFor((int) $this->character->experience);
        $skills = $this->own('character_skills')->get()->keyBy('skill');
        $blessings = $this->own('character_blessings')->pluck('amount', 'blessing');
        [$health, $mana, $capacity] = self::GAINS[BazaarCharacterDetails::BASE_VOCATION[(int) $this->character->vocation] ?? 0] ?? [5, 5, 10];
        $early = min($level - 1, 7);
        $later = $level - 1 - $early;

        $values = [
            'level' => $level, 'vocation' => (int) $this->character->vocation, 'sex' => (int) $this->character->sex,
            'experience' => (int) $this->character->experience,
            'healthmax' => 150 + $early * 5 + $later * $health,
            'manamax' => 55 + $early * 5 + $later * $mana,
            'cap' => 400 + $early * 10 + $later * $capacity,
            'balance' => (int) $this->own('character_banks')->value('balance'),
            'maglevel' => (int) ($skills[0]->level ?? 0), 'manaspent' => (int) ($skills[0]->tries ?? 0),
            'task_points' => (int) ($this->data()['task.points'] ?? 0),
            'bounty_points_earned' => (int) ($this->data()['totals.bounty_points_earned'] ?? 0),
            'prey_wildcard' => (int) $this->character->prey_cards,
            'forge_dusts' => (int) $this->character->dust, 'forge_dust_level' => (int) $this->character->dust_limit,
            'boss_points' => (int) $this->own('character_scores')->where('ranking', GameWorld::BOSS_POINTS_RANKING)->value('points'),
        ];
        foreach (self::SKILLS as $number => $name) {
            $values["skill_{$name}"] = (int) ($skills[$number]->level ?? 10);
            $values["skill_{$name}_tries"] = (int) ($skills[$number]->tries ?? 0);
        }
        foreach (array_keys(CanaryData::BLESSINGS) as $number) {
            $values["blessings{$number}"] = (int) ($blessings[$number] ?? 0);
        }

        return (object) array_merge((array) $player, $values);
    }

    /** Nível de quem tem essa experiência: o maior cuja experiência já foi alcançada. */
    public static function levelFor(int $experience): int
    {
        [$reached, $beyond] = [1, 20_000];
        while ($beyond - $reached > 1) {
            $middle = intdiv($reached + $beyond, 2);
            if (intdiv($middle ** 3 - 6 * $middle ** 2 + 17 * $middle - 12, 3) * 50 <= $experience) {
                $reached = $middle;
            } else {
                $beyond = $middle;
            }
        }

        return $reached;
    }

    public function player(): object
    {
        return $this->player;
    }

    public function scope(string $prefix): array
    {
        $prefix = rtrim($prefix, '.').'.';
        $found = [];
        foreach ($this->data() as $name => $value) {
            if (str_starts_with($name, $prefix)) {
                $found[substr($name, strlen($prefix))] = $value;
            }
        }

        return $found;
    }

    public function storages(array $keys): array
    {
        $found = [];
        foreach ($keys as $key) {
            $value = $this->data()["storage.{$key}"] ?? null;
            if (is_numeric($value)) {
                $found[$key] = (int) $value;
            }
        }

        return $found;
    }

    public function items(): array
    {
        $rows = $this->own('items')->where(fn ($q) => $q->whereNull('kept_in')->orWhere('kept_in', '!=', self::REWARD_CHEST))
            ->get(['id', 'container_id', 'kept_in', 'position', 'type_id', 'count', self::PACKED_TYPE]);
        $byId = $rows->keyBy('id');
        // Itens com cargas guardam as cargas em `count`: cada linha é um item só.
        $charged = CanaryData::chargedItems();

        $found = ['items' => [], 'store_inbox' => []];
        foreach ($rows as $row) {
            $outermost = $row;
            while ($outermost->container_id !== null && isset($byId[$outermost->container_id])) {
                $outermost = $byId[$outermost->container_id];
            }
            if ($outermost->container_id !== null) {
                continue; // Dentro do baú de recompensas.
            }
            $inStoreInbox = $outermost->kept_in === null && (int) $outermost->position === self::STORE_INBOX_SLOT;
            if ($inStoreInbox && $outermost === $row) {
                continue;
            }
            $list = $inStoreInbox ? 'store_inbox' : 'items';
            $inside = (int) $row->type_id === self::DECORATION_KIT ? (int) $row->packed_type : 0;
            $type = $inside > 0 && $inside <= 0xFFFF ? $inside : (int) $row->type_id;
            $found[$list][$type] = ($found[$list][$type] ?? 0) + (isset($charged[$type]) ? 1 : max(1, (int) $row->count));
        }
        foreach ($this->own('character_stash')->pluck('amount', 'type_id') as $type => $amount) {
            $found['items'][$type] = ($found['items'][$type] ?? 0) + (int) $amount;
        }

        return $found;
    }

    public function wardrobe(): array
    {
        // character_companions.kind: 1 montaria (id), 2 familiar (looktype).
        $companions = $this->own('character_companions')->get(['kind', 'companion'])->groupBy('kind');
        $of = fn (int $kind) => ($companions[$kind] ?? collect())->map(fn ($row) => (int) $row->companion)->values()->all();

        return [
            'outfits' => $this->own('character_outfits')->pluck('addons', 'look')->map(fn ($addons) => (int) $addons)->all(),
            'mounts' => $of(1), 'familiars' => $of(2),
        ];
    }

    /** O banco guarda o que foi ganho; o gasto é o preço dos charms que o personagem tem. */
    public function charms(): array
    {
        $tiers = $this->own('character_charms')->where('tier', '>', 0)->pluck('tier', 'charm')->map(fn ($tier) => (int) $tier)->all();
        $costs = CanaryData::charmCosts();
        $spent = ['Major' => 0, 'Minor' => 0];
        $echoes = (int) $this->character->charm_echoes;
        foreach ($tiers as $charm => $tier) {
            [$name, $category] = CanaryData::CHARMS[$charm] ?? [null, null];
            if ($name === null) {
                continue;
            }
            $spent[$category] += array_sum(array_slice($costs[$name] ?? [], 0, $tier));
            $echoes += $category === 'Major' ? array_sum(array_slice(self::ECHOES_PER_TIER, 0, $tier)) : 0;
        }
        $points = (int) $this->character->charm_points;

        return [
            'expansion' => (bool) $this->character->charm_expansion,
            'points' => max(0, $points - $spent['Major']), 'max_points' => $points,
            'echoes' => max(0, $echoes - $spent['Minor']), 'max_echoes' => $echoes,
            'tiers' => $tiers,
        ];
    }

    /** O hireling é a lâmpada dele. As que trabalham numa casa não aparecem: quem vende não pode ter casa. */
    public function hirelings(): array
    {
        return $this->own('items')->where('type_id', self::HIRELING_LAMP)->orderBy('id')->pluck('attributes')
            ->map(fn ($json) => (array) json_decode((string) $json, true))
            ->map(fn (array $lamp) => ['name' => (string) ($lamp['hireling.name'] ?? 'Hireling'), 'male' => (bool) ($lamp['hireling.male'] ?? false), 'active' => false])
            ->all();
    }

    public function dailyStreak(): int
    {
        return max(0, (int) ($this->data()['daily-reward.streak'] ?? 0));
    }

    public function hasThirdPrey(): bool
    {
        return (bool) $this->character->third_prey;
    }

    public function kills(): array
    {
        return $this->own('character_hunts')->where('kills', '>', 0)->pluck('kills', 'race')->map(fn ($kills) => (int) $kills)->all();
    }

    public function mastery(): array
    {
        $monsters = CanaryData::bestiary();
        $names = $this->own('character_hunts')->where('mastered', 1)->pluck('race')
            ->map(fn ($race) => $monsters[(int) $race]['name'] ?? "Criatura #{$race}")->all();
        sort($names);

        return $names;
    }

    public function proficiency(): array
    {
        $perks = $this->own('character_weapon_perks')->selectRaw('type_id, count(*) as total')->groupBy('type_id')->pluck('total', 'type_id');

        return $this->own('character_weapons')->pluck('experience', 'type_id')
            ->map(fn ($experience, $type) => ['experience' => (int) $experience, 'mastered' => null, 'perks' => (int) ($perks[$type] ?? 0)])->all();
    }

    public function gems(): array
    {
        $grades = $this->own('character_mods')->get(['is_supreme', 'number', 'grade']);

        return [
            'gems' => $this->own('character_gems')->orderBy('number')->get()->map(fn ($gem) => [
                'affinity' => null, 'quality' => (int) $gem->quality, 'active' => (int) $gem->vessel > 0,
                'mods' => [(int) $gem->first_mod, (int) $gem->second_mod, (int) $gem->supreme_mod],
            ])->all(),
            'basic_grades' => $grades->where('is_supreme', 0)->pluck('grade', 'number')->all(),
            'supreme_grades' => $grades->where('is_supreme', 1)->pluck('grade', 'number')->all(),
        ];
    }

    public function wheelPointsUsed(): int
    {
        return (int) $this->own('character_wheel')->sum('points');
    }

    public function wheelScrolls(): array
    {
        $read = (int) $this->character->wheel_scrolls;

        return array_values(array_filter(self::SCROLLS, fn ($bit) => ($read >> $bit & 1) === 1, ARRAY_FILTER_USE_KEY));
    }

    /** @return array<string, mixed> character_data: nome => valor (JSON) */
    private function data(): array
    {
        return $this->data ??= $this->own('character_data')->pluck('value', 'name')->map(fn ($json) => json_decode((string) $json, true))->all();
    }

    /** Linhas deste personagem numa tabela do mundo. */
    private function own(string $table): Builder
    {
        return DB::connection('canary')->table("{$this->database}.{$table}")->where('character_id', $this->id);
    }
}
