<?php

namespace App\Support;

/**
 * Emblema de guilda do Kinetix: um número só, com um byte para cada parte (padrão, duas cores de roupa e símbolo).
 * Padrões e símbolos são os do cliente (modules/corelib/ui/uiguildemblem.lua): a ordem é a do número guardado.
 */
class GuildEmblem
{
    /** Onde vai a segunda cor, em doze avos do escudo: [esquerda, topo, largura, altura]. */
    private const PATTERNS = [
        1 => [],
        2 => [[6, 0, 6, 12]],
        3 => [[0, 6, 12, 6]],
        4 => [[6, 0, 6, 6], [0, 6, 6, 6]],
        5 => [[4, 0, 4, 12]],
        6 => [[0, 4, 12, 4]],
        7 => [[5, 0, 2, 12], [0, 5, 12, 2]],
        8 => [[0, 0, 12, 2], [0, 10, 12, 2], [0, 2, 2, 8], [10, 2, 2, 8]],
    ];

    /** Símbolos em public/images/guild/symbols.png: uma faixa de quadros de 32 px, na ordem do cliente. */
    private const SYMBOLS = 32;

    /** Matizes por linha da paleta de roupas; a primeira coluna é a dos cinzas. */
    private const HUES = 19;

    /** Saturação e brilho de cada linha da paleta. */
    private const ROWS = [[0.25, 1], [0.25, 0.75], [0.5, 0.75], [0.667, 0.75], [1, 1], [1, 0.75], [1, 0.5]];

    /** Fundo do escudo em CSS, ou null se a guilda não tem emblema. */
    public static function background(int $emblem): ?string
    {
        $pattern = self::PATTERNS[$emblem >> 24 & 255] ?? null;
        if ($pattern === null) {
            return null;
        }
        [$first, $second] = [self::color($emblem >> 16 & 255), self::color($emblem >> 8 & 255)];
        $percent = fn (int $part, int $whole) => $whole === 0 ? 0 : round($part / $whole * 100, 3);
        $layers = array_map(fn (array $part) => sprintf(
            'linear-gradient(%s,%s) %s%% %s%% / %s%% %s%% no-repeat', $second, $second,
            // No CSS, a posição em % é a parte do espaço que sobra.
            $percent($part[0], 12 - $part[2]), $percent($part[1], 12 - $part[3]), $percent($part[2], 12), $percent($part[3], 12),
        ), $pattern);

        return 'background: '.implode(', ', [...$layers, $first]);
    }

    /** Posição do símbolo na faixa, a partir de 0, ou null. */
    public static function symbol(int $emblem): ?int
    {
        $symbol = $emblem & 255;

        return $symbol >= 1 && $symbol <= self::SYMBOLS ? $symbol - 1 : null;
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
