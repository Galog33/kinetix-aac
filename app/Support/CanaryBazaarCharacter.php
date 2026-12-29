<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Personagem do Char Bazaar lido das tabelas do Canary: players, player_items/depot/inbox/stash,
 * player_storage (outfits, montarias, familiares, mortes), player_charms, player_hirelings e kv_store.
 */
class CanaryBazaarCharacter implements BazaarCharacter
{
    private const OUTFITS_KEY = 10_001_000;

    private const MOUNTS_KEY = 10_002_001;

    private const FAMILIARS_KEY = 10_003_000;

    /** STORAGEVALUE_BESTIARYKILLCOUNT: mortes na storage 61305000 + raceId. */
    private const KILLS_KEY = 61_305_000;

    /** CONST_SLOT_STORE_INBOX. */
    private const STORE_INBOX_SLOT = 11;

    /** DailyReward.storages.currentDayStreak (data/modules/scripts/daily_reward/daily_reward.lua). */
    private const DAILY_STREAK_KEY = 14897;

    private int $id;

    public function __construct(private readonly object $player)
    {
        $this->id = (int) $player->id;
    }

    public function player(): object
    {
        return $this->player;
    }

    public function scope(string $prefix): array
    {
        return CanaryKv::scope("player.{$this->id}.{$prefix}");
    }

    public function storages(array $keys): array
    {
        return $keys === [] ? [] : $this->db()->table('player_storage')->where('player_id', $this->id)
            ->whereIn('key', array_unique($keys))->pluck('value', 'key')->map(fn ($value) => (int) $value)->all();
    }

    public function items(): array
    {
        $items = [];
        $storeInbox = [];
        $add = function (array &$into, int $itemId, int $count): void {
            $into[$itemId] = ($into[$itemId] ?? 0) + $count;
        };

        // Store inbox: container no slot 11; o que está dentro dele (pid = sid do pai) vai à parte.
        $rows = $this->db()->table('player_items')->where('player_id', $this->id)->get(['pid', 'sid', 'itemtype', 'count']);
        $inboxSids = $rows->where('pid', self::STORE_INBOX_SLOT)->pluck('sid')->map(fn ($sid) => (int) $sid)->flip()->all();
        foreach ($rows->sortBy('sid') as $row) {
            $count = max(1, (int) $row->count);
            if ((int) $row->pid === self::STORE_INBOX_SLOT) {
                continue;
            }
            if (isset($inboxSids[(int) $row->pid])) {
                $inboxSids[(int) $row->sid] = true;
                $add($storeInbox, (int) $row->itemtype, $count);
            } else {
                $add($items, (int) $row->itemtype, $count);
            }
        }
        foreach (['player_depotitems', 'player_inboxitems'] as $table) {
            foreach ($this->db()->table($table)->where('player_id', $this->id)->get(['itemtype', 'count']) as $row) {
                $add($items, (int) $row->itemtype, max(1, (int) $row->count));
            }
        }
        foreach ($this->db()->table('player_stash')->where('player_id', $this->id)->get(['item_id', 'item_count']) as $row) {
            $add($items, (int) $row->item_id, (int) $row->item_count);
        }

        return ['items' => $items, 'store_inbox' => $storeInbox];
    }

    public function wardrobe(): array
    {
        $storage = $this->db()->table('player_storage')->where('player_id', $this->id)
            ->whereBetween('key', [self::OUTFITS_KEY, self::FAMILIARS_KEY + 999])->pluck('value', 'key');

        $outfits = [];
        $mounts = [];
        $familiars = [];
        foreach ($storage as $key => $value) {
            $key = (int) $key;
            $value = (int) $value;
            if ($key > self::OUTFITS_KEY && $key < self::OUTFITS_KEY + 1000) {
                // looktype << 16 | addons
                $outfits[$value >> 16] = ($outfits[$value >> 16] ?? 0) | ($value & 0xFF);
            } elseif ($key >= self::MOUNTS_KEY && $key < self::MOUNTS_KEY + 10 && $value > 0) {
                for ($bit = 0; $bit < 31; $bit++) {
                    if ($value & (1 << $bit)) {
                        $mounts[] = ($key - self::MOUNTS_KEY) * 31 + $bit + 1;
                    }
                }
            } elseif ($key > self::FAMILIARS_KEY && $key < self::FAMILIARS_KEY + 1000) {
                $familiars[] = $value >> 16;
            }
        }

        return ['outfits' => $outfits, 'mounts' => $mounts, 'familiars' => $familiars];
    }

    /** player_charms: pontos e o BLOB `charms` (por charm, na ordem do enum: raceId uint16 + tier uint8). */
    public function charms(): array
    {
        $row = $this->db()->table('player_charms')->where('player_id', $this->id)->first();
        $tiers = [];
        foreach (str_split((string) ($row->charms ?? ''), 3) as $charm => $chunk) {
            if (strlen($chunk) === 3 && ord($chunk[2]) > 0) {
                $tiers[$charm] = ord($chunk[2]);
            }
        }

        return [
            'expansion' => (bool) ($row->charm_expansion ?? false),
            'points' => (int) ($row->charm_points ?? 0), 'max_points' => (int) ($row->max_charm_points ?? 0),
            'echoes' => (int) ($row->minor_charm_echoes ?? 0), 'max_echoes' => (int) ($row->max_minor_charm_echoes ?? 0),
            'tiers' => $tiers,
        ];
    }

    public function hirelings(): array
    {
        return $this->db()->table('player_hirelings')->where('player_id', $this->id)->orderBy('id')->get(['name', 'sex', 'active'])
            ->map(fn ($h) => ['name' => (string) $h->name, 'male' => (int) $h->sex !== 2, 'active' => (bool) $h->active])->all();
    }

    public function dailyStreak(): int
    {
        return max(0, $this->storages([self::DAILY_STREAK_KEY])[self::DAILY_STREAK_KEY] ?? 0);
    }

    /** Terceiro slot de prey (PreySlot_Three) liberado na store: estado diferente de bloqueado. */
    public function hasThirdPrey(): bool
    {
        return $this->db()->table('player_prey')->where('player_id', $this->id)->where('slot', 2)->where('state', '>', 0)->exists();
    }

    public function kills(): array
    {
        $kills = [];
        foreach ($this->db()->table('player_storage')->where('player_id', $this->id)
            ->whereBetween('key', [self::KILLS_KEY, self::KILLS_KEY + 0xFFFF])->where('value', '>', 0)->pluck('value', 'key') as $key => $count) {
            $kills[$key - self::KILLS_KEY] = (int) $count;
        }

        return $kills;
    }

    /** Blob players.animus_mastery: nomes dos monstros (uint16 de tamanho + texto, em minúsculas). */
    public function mastery(): array
    {
        $blob = (string) ($this->player->animus_mastery ?? '');
        $names = [];
        for ($pos = 0; $pos + 2 <= strlen($blob);) {
            $length = unpack('v', $blob, $pos)[1];
            $names[] = ucwords(substr($blob, $pos + 2, $length), " -\t");
            $pos += 2 + $length;
        }

        return $names;
    }

    /** kv "weapon-proficiency.<id da arma>". */
    public function proficiency(): array
    {
        $weapons = [];
        foreach ($this->scope('weapon-proficiency') as $itemId => $data) {
            if (ctype_digit((string) $itemId) && is_array($data)) {
                $weapons[(int) $itemId] = [
                    'experience' => max(0, (int) ($data['experience'] ?? 0)),
                    'mastered' => (bool) ($data['mastered'] ?? false),
                    'perks' => count((array) ($data['perks'] ?? [])),
                ];
            }
        }

        return $weapons;
    }

    /** kv "wheel-of-destiny.gems": revealed.<uuid>, active.<vessel> e os graus Lesser.<mod>.grade / Greater.<mod>.grade. */
    public function gems(): array
    {
        $active = [];
        $revealed = [];
        $grades = ['Lesser' => [], 'Greater' => []];
        foreach ($this->scope('wheel-of-destiny.gems') as $key => $value) {
            if (str_starts_with($key, 'active.')) {
                $active[(string) $value] = true;
            } elseif (str_starts_with($key, 'revealed.') && is_array($value)) {
                $revealed[substr($key, 9)] = $value;
            } elseif (preg_match('/^(Lesser|Greater)\.(\d+)\.grade$/', $key, $m)) {
                $grades[$m[1]][(int) $m[2]] = (int) $value;
            }
        }
        $gems = [];
        foreach ($revealed as $uuid => $gem) {
            $gems[] = [
                'affinity' => (int) ($gem['affinity'] ?? 0), 'quality' => (int) ($gem['quality'] ?? 0), 'active' => isset($active[$uuid]),
                'mods' => [(int) ($gem['basicModifier1'] ?? 0), (int) ($gem['basicModifier2'] ?? 0), (int) ($gem['supremeModifier'] ?? 0)],
            ];
        }

        return ['gems' => $gems, 'basic_grades' => $grades['Lesser'], 'supreme_grades' => $grades['Greater']];
    }

    /** Soma dos pontos por slot no blob player_wheeldata.slot (uint8 slot + uint16 pontos). */
    public function wheelPointsUsed(): int
    {
        $blob = (string) $this->db()->table('player_wheeldata')->where('player_id', $this->id)->value('slot');
        $used = 0;
        for ($pos = 0; $pos + 3 <= strlen($blob); $pos += 3) {
            $used += unpack('v', $blob, $pos + 1)[1];
        }

        return $used;
    }

    public function wheelScrolls(): array
    {
        return array_keys(array_filter($this->scope('wheel-of-destiny.scrolls')));
    }

    private function db(): ConnectionInterface
    {
        return DB::connection('canary');
    }
}
