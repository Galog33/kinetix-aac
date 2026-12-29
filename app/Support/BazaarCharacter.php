<?php

namespace App\Support;

/**
 * O que a página de detalhes do Char Bazaar precisa saber de um personagem, venha de que servidor vier.
 *
 * Quem lê: `CanaryBazaarCharacter` (tabelas do Canary) e `KinetixBazaarCharacter` (banco do mundo no Kinetix).
 * Nomes, textos e fórmulas ficam em `BazaarCharacterDetails`.
 */
interface BazaarCharacter
{
    /** Personagem com as colunas de `players` do Canary (level, vocation, sex, healthmax, skill_*, balance...). */
    public function player(): object;

    /**
     * Dados guardados por nome que começam com `$prefix`, sem o prefixo.
     *
     * @return array<string, mixed>
     */
    public function scope(string $prefix): array;

    /**
     * Storages do personagem.
     *
     * @param  list<int>  $keys
     * @return array<int, int> chave => valor, só as que existem
     */
    public function storages(array $keys): array;

    /** @return array{items: array<int, int>, store_inbox: array<int, int>} id do item => quantidade */
    public function items(): array;

    /**
     * @return array{outfits: array<int, int>, mounts: list<int>, familiars: list<int>}
     *                                                                                  outfits: looktype => addons; mounts: ids; familiars: looktypes
     */
    public function wardrobe(): array;

    /** @return array{expansion: bool, points: int, max_points: int, echoes: int, max_echoes: int, tiers: array<int, int>} tiers: charm => grau */
    public function charms(): array;

    /** @return list<array{name: string, male: bool, active: bool}> */
    public function hirelings(): array;

    public function dailyStreak(): int;

    public function hasThirdPrey(): bool;

    /** @return array<int, int> raceId => mortes, do Bestiário e do Bosstiary */
    public function kills(): array;

    /** @return list<string> monstros com Animus Mastery */
    public function mastery(): array;

    /** @return array<int, array{experience: int, mastered: ?bool, perks: int}> id da arma => proficiência; mastered null = sai da experiência */
    public function proficiency(): array;

    /**
     * Gems reveladas e os graus dos mods. `affinity` null = o servidor não guarda.
     *
     * @return array{gems: list<array{affinity: ?int, quality: int, mods: array{int, int, int}, active: bool}>, basic_grades: array<int, int>, supreme_grades: array<int, int>}
     */
    public function gems(): array;

    /** Pontos colocados na Wheel of Destiny. */
    public function wheelPointsUsed(): int;

    /** @return list<string> scrolls de promoção lidos (abridged, basic...) */
    public function wheelScrolls(): array;
}
