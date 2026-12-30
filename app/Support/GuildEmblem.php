<?php

namespace App\Support;

/**
 * Emblema de guilda do Kinetix: um número só, com um byte para cada parte (padrão, duas cores de roupa e símbolo).
 * Padrões e símbolos são os do cliente (modules/corelib/ui/uiguildemblem.lua): a ordem é a do número guardado.
 */
class GuildEmblem
{
    /** Padrões em public/images/guild/patterns.png: uma faixa de quadros brancos, que a segunda cor tinge. */
    public const PATTERNS = 20;

    /** Símbolos oficiais em public/images/guild/symbols.png: quadros de 32 px, na ordem do cliente. */
    public const SYMBOLS = 32;

    /** Símbolos nossos em public/images/guild/figures.png, do tamanho do emblema. Os números vêm depois dos oficiais. */
    public const FIGURES = 14;

    /** Matizes por linha da paleta de roupas; a primeira coluna é a dos cinzas. */
    private const HUES = 19;

    /** Saturação e brilho de cada linha da paleta. */
    private const ROWS = [[0.25, 1], [0.25, 0.75], [0.5, 0.75], [0.667, 0.75], [1, 1], [1, 0.75], [1, 0.5]];

    /**
     * As camadas do emblema em CSS, ou null se a guilda não tem um. Tudo em %, para servir a qualquer tamanho.
     *
     * @return array{ground: string, pattern: string}|null
     */
    public static function field(int $emblem): ?array
    {
        $pattern = $emblem >> 24 & 255;
        if ($pattern < 1 || $pattern > self::PATTERNS) {
            return null;
        }

        return [
            'ground' => 'background: '.self::color($emblem >> 16 & 255),
            'pattern' => 'background: '.self::color($emblem >> 8 & 255).'; '.self::frame('mask', $pattern - 1, self::PATTERNS),
        ];
    }

    /**
     * O símbolo: a classe da faixa e a posição do quadro nela, ou null.
     *
     * @return array{class: string, style: string}|null
     */
    public static function symbol(int $emblem): ?array
    {
        $symbol = ($emblem & 255) - 1;

        return match (true) {
            $symbol < 0 || $symbol >= self::SYMBOLS + self::FIGURES => null,
            $symbol < self::SYMBOLS => ['class' => 'gd-symbol', 'style' => self::frame('background', $symbol, self::SYMBOLS)],
            default => ['class' => 'gd-symbol gd-figure', 'style' => self::frame('background', $symbol - self::SYMBOLS, self::FIGURES)],
        };
    }

    /** Um quadro de uma faixa: no CSS, a posição em % é a parte do espaço que sobra. */
    private static function frame(string $property, int $place, int $frames): string
    {
        return sprintf('%s-position: %s%% 0; %s-size: %d%% 100%%', $property, round($place / ($frames - 1) * 100, 4), $property, $frames * 100);
    }

    /** Uma cor de roupa do jogo, como `rgb(...)`. */
    public static function color(int $color): string
    {
        $rows = count(self::ROWS);
        if ($color >= self::HUES * $rows) {
            $color = 0;
        }
        $column = $color % self::HUES;
        [$saturation, $value] = $column === 0 ? [0, 1 - $color / self::HUES / $rows] : self::ROWS[intdiv($color, self::HUES)];
        $hue = $column / (self::HUES - 1) * 6;
        $part = function (int $offset) use ($hue, $saturation, $value) {
            $k = fmod($offset + $hue, 6);

            return (int) (255 * ($value - $value * $saturation * max(0, min($k, 4 - $k, 1))));
        };

        return "rgb({$part(5)},{$part(3)},{$part(1)})";
    }
}
