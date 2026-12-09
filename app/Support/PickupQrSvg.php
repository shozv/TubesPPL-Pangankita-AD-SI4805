<?php

namespace App\Support;

/**
 * Generator SVG matriks QR deterministik tanpa ketergantungan eksternal (PBI-10).
 * Menampilkan pola finder 7x7 pada tiga sudut, timing guide, serta grid data berbasis hash payload.
 */
class PickupQrSvg
{
    public static function render(string $payload, int $size = 184): string
    {
        $grid = 25;
        $quiet = 2;
        $total = $grid + ($quiet * 2);
        $matrix = array_fill(0, $grid, array_fill(0, $grid, false));

        self::placeFinder($matrix, 0, 0);
        self::placeFinder($matrix, 0, $grid - 7);
        self::placeFinder($matrix, $grid - 7, 0);

        // Timing patterns
        for ($i = 8; $i < $grid - 8; $i++) {
            $bit = ($i % 2) === 0;
            $matrix[6][$i] = $bit;
            $matrix[$i][6] = $bit;
        }

        // Isi modul data secara deterministik dari payload
        $hashStream = '';
        for ($round = 0; $round < 6; $round++) {
            $hashStream .= hash('sha256', $payload . '|' . $round, true);
        }

        $bitIndex = 0;
        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                if (self::isReserved($r, $c, $grid)) {
                    continue;
                }

                $byte = ord($hashStream[intdiv($bitIndex, 8) % strlen($hashStream)]);
                $matrix[$r][$c] = (($byte >> ($bitIndex % 8)) & 1) === 1;
                $bitIndex++;
            }
        }

        $rects = '';
        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $rects .= '<rect x="' . $x . '" y="' . $y . '" width="1" height="1"/>';
                }
            }
        }

        $escaped = htmlspecialchars($payload, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" role="img" aria-label="QR Code serah terima %3$s" class="block"><rect width="%1$d" height="%1$d" fill="#ffffff"/><g fill="#0f172a">%4$s</g></svg>',
            $total,
            $size,
            $escaped,
            $rects
        );
    }

    private static function placeFinder(array &$matrix, int $top, int $left): void
    {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $isBorder = $r === 0 || $r === 6 || $c === 0 || $c === 6;
                $isCenter = $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4;
                $matrix[$top + $r][$left + $c] = $isBorder || $isCenter;
            }
        }
    }

    private static function isReserved(int $r, int $c, int $grid): bool
    {
        // Finder + separator 8x8 di tiga sudut
        if (($r < 8 && $c < 8) || ($r < 8 && $c >= $grid - 8) || ($r >= $grid - 8 && $c < 8)) {
            return true;
        }

        // Timing pattern
        return $r === 6 || $c === 6;
    }
}
