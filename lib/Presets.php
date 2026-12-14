<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex_addon;

/**
 * Raster: wie viele Spalten, welche Breiten (nur für die Vorschau im Backend) und welches HTML auf der Website.
 * Im HTML stehen die Spalten als Platzhalter {{col1}} … {{col4}}. So bleibt das Markup frei (eigenes CSS, UIkit,
 * Bootstrap …) und übernommene Gridblock-Vorlagen sehen auf der Website genauso aus wie vorher.
 *
 *
 * Verstellbare Breiten: Steht im HTML {{w1}} … {{w4}} (Anzahl Einheiten, z. B. 8 von 12) oder {{w1:frac}} (gekürzter
 * Bruch, z. B. 2-3), lassen sich die Breiten je Block im Backend mit Greifern ändern. `steps` ist die Zahl der
 * Einheiten (12 für Tailwind, Bootstrap und das eigene Raster, 6 für UIkit-Brüche).
 *
 * @phpstan-type Preset array{key: string, label: string, columns: int, widths: list<int>, steps: int, markup: string}
 */
final class Presets
{
    /** @return array<string, Preset> */
    public static function all(): array
    {
        $stored = rex_addon::get('fluid_columns')->getConfig('presets', []);
        $out = [];
        foreach (is_array($stored) ? $stored : [] as $preset) {
            $preset = self::normalize((array) $preset);
            if ('' !== $preset['key']) {
                $out[$preset['key']] = $preset;
            }
        }

        return $out;
    }

    /** @return Preset|null */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @param array<string, Preset> $presets */
    public static function save(array $presets): void
    {
        $list = [];
        foreach ($presets as $preset) {
            $preset = self::normalize($preset);
            if ('' !== $preset['key']) {
                $list[] = $preset;
            }
        }
        rex_addon::get('fluid_columns')->setConfig('presets', $list);
    }

    /**
     * @param array<string, mixed> $preset
     * @return Preset
     */
    public static function normalize(array $preset): array
    {
        $columns = max(1, min(Columns::MAX_COLUMNS, (int) ($preset['columns'] ?? 2)));
        $widths = $preset['widths'] ?? [];
        if (is_string($widths)) {
            $widths = preg_split('/[^0-9]+/', $widths, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        $widths = array_values(array_map('intval', (array) $widths));
        $widths = array_slice($widths, 0, $columns);
        while (count($widths) < $columns) {
            $widths[] = 1;
        }

        return [
            'key' => self::cleanKey((string) ($preset['key'] ?? '')),
            'label' => trim((string) ($preset['label'] ?? '')),
            'columns' => $columns,
            'widths' => $widths,
            'steps' => max(2, min(24, (int) ($preset['steps'] ?? 12) ?: 12)),
            'markup' => (string) ($preset['markup'] ?? self::defaultMarkup($columns, 'fc-grid')),
        ];
    }

    /** Raster mit {{w1}} bzw. {{w1:frac}} im HTML: Breiten je Block verstellbar */
    public static function adjustable(array $preset): bool
    {
        return $preset['columns'] >= 2 && $preset['steps'] >= $preset['columns']
            && 1 === preg_match('/\{\{w1(:frac)?\}\}/', $preset['markup']);
    }

    /**
     * Breiten des Rasters in Einheiten (z. B. 2 : 1 bei 12 Einheiten → 8, 4), jede Spalte mindestens 1.
     *
     * @return list<int>
     */
    public static function defaultUnits(array $preset): array
    {
        $steps = $preset['steps'];
        $widths = array_map(static fn (int $w): int => max(1, $w), $preset['widths']);
        $sum = array_sum($widths);
        $exact = array_map(static fn (int $w): float => $w * $steps / $sum, $widths);
        $units = array_map(static fn (float $x): int => max(1, (int) floor($x)), $exact);
        // fehlende Einheiten dorthin, wo am meisten abgeschnitten wurde; überzählige (Mindestbreite) dort weg,
        // wo am meisten aufgerundet wurde
        while (array_sum($units) !== $steps) {
            $diff = array_map(static fn (int $u, float $x): float => $x - $u, $units, $exact);
            if (array_sum($units) < $steps) {
                ++$units[array_search(max($diff), $diff, true)];
                continue;
            }
            $candidates = array_filter($diff, static fn (float $d, int $i): bool => $units[$i] > 1, ARRAY_FILTER_USE_BOTH);
            --$units[array_search(min($candidates), $candidates, true)];
        }

        return array_values($units);
    }

    /**
     * Gespeicherte Breiten eines Blocks prüfen: passende Anzahl, jede ≥ 1, Summe = Einheiten des Rasters.
     *
     * @return list<int>|null null = ungültig oder leer
     */
    public static function parseUnits(array $preset, string $stored): ?array
    {
        if (!self::adjustable($preset) || '' === trim($stored)) {
            return null;
        }
        $units = preg_split('/[^0-9]+/', $stored, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $units = array_map('intval', $units);
        if (count($units) !== $preset['columns'] || min($units) < 1 || array_sum($units) !== $preset['steps']) {
            return null;
        }

        return $units;
    }

    /** @return list<int> Breiten eines Blocks: eigene, sonst die des Rasters */
    public static function units(array $preset, string $stored): array
    {
        return self::parseUnits($preset, $stored) ?? self::defaultUnits($preset);
    }

    public static function cleanKey(string $key): string
    {
        return trim((string) preg_replace('/[^a-z0-9_-]+/', '-', strtolower($key)), '-');
    }

    public static function defaultMarkup(int $columns, string $modifier): string
    {
        $html = '<div class="fc-grid ' . $modifier . '">' . "\n";
        for ($i = 1; $i <= $columns; ++$i) {
            $html .= '    <div class="fc-col">{{col' . $i . '}}</div>' . "\n";
        }

        return $html . '</div>';
    }

    /** Raster mit verstellbaren Breiten im eigenen CSS (12 Einheiten, fc-span-N) */
    public static function adjustableMarkup(int $columns): string
    {
        $html = '<div class="fc-grid fc-grid--12 fc-grid--cols-' . $columns . '">' . "\n";
        for ($i = 1; $i <= $columns; ++$i) {
            $html .= '    <div class="fc-col fc-span-{{w' . $i . '}}">{{col' . $i . '}}</div>' . "\n";
        }

        return $html . '</div>';
    }

    /**
     * Raster für eine neue Installation (eigenes, schlankes CSS in assets/fluid_columns.css).
     *
     * @return array<string, Preset>
     */
    public static function defaults(): array
    {
        $defs = [
            '1-1' => ['2 Spalten · 50 / 50', [1, 1]],
            '2-1' => ['2 Spalten · 66 / 33', [2, 1]],
            '1-2' => ['2 Spalten · 33 / 66', [1, 2]],
            '1-1-1' => ['3 Spalten', [1, 1, 1]],
            '1-1-1-1' => ['4 Spalten', [1, 1, 1, 1]],
        ];
        $out = [];
        foreach ($defs as $key => [$label, $widths]) {
            $out[$key] = self::normalize([
                'key' => $key,
                'label' => $label,
                'columns' => count($widths),
                'widths' => $widths,
                'steps' => 12,
                'markup' => self::adjustableMarkup(count($widths)),
            ]);
        }

        return $out;
    }

    /**
     * Spalten einsetzen. Mehr Blöcke als Spalten im Raster: Sie landen in der letzten Spalte (es geht nichts verloren).
     *
     * @param Preset $preset
     * @param array<int, string> $columns Spalte (1–4) → HTML
     * @param string $widths eigene Breiten des Blocks (leer = Breiten des Rasters)
     */
    public static function render(array $preset, array $columns, string $widths = ''): string
    {
        $n = $preset['columns'];
        $cols = array_fill(1, $n, '');
        foreach ($columns as $col => $html) {
            $cols[max(1, min($n, (int) $col))] .= $html;
        }
        $replace = [];
        for ($i = 1; $i <= Columns::MAX_COLUMNS; ++$i) {
            $replace['{{col' . $i . '}}'] = $cols[$i] ?? '';
        }
        if (self::adjustable($preset)) {
            foreach (self::units($preset, $widths) as $i => $u) {
                $replace['{{w' . ($i + 1) . '}}'] = (string) $u;
                $replace['{{w' . ($i + 1) . ':frac}}'] = self::fraction($u, $preset['steps']);
            }
        }

        return strtr($preset['markup'], $replace);
    }

    /** 4 von 12 → „1-3“, 12 von 12 → „1-1“ (Schreibweise wie UIkit: uk-width-1-3) */
    public static function fraction(int $units, int $steps): string
    {
        $a = $units;
        $b = $steps;
        while (0 !== $b) {
            [$a, $b] = [$b, $a % $b];
        }
        $gcd = max(1, $a);

        return ($units / $gcd) . '-' . ($steps / $gcd);
    }

    /** Verwendung je Raster: key → Anzahl Layout-Blöcke */
    public static function usage(): array
    {
        $id = Columns::layoutModuleId();
        if (!$id) {
            return [];
        }
        $out = [];
        $sql = \rex_sql::factory();
        foreach ($sql->getArray('SELECT value1, COUNT(*) n FROM ' . \rex::getTable('article_slice') . ' WHERE module_id = ? GROUP BY value1', [$id]) as $row) {
            $out[(string) $row['value1']] = (int) $row['n'];
        }

        return $out;
    }
}
