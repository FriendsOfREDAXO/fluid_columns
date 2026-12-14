<?php

namespace KLXM\FluidColumns;

use rex_addon;

/**
 * Raster: wie viele Spalten, welche Breiten (nur für die Vorschau im Backend) und welches HTML auf der Website.
 * Im HTML stehen die Spalten als Platzhalter {{col1}} … {{col4}}. So bleibt das Markup frei (eigenes CSS, UIkit,
 * Bootstrap …) und übernommene Gridblock-Vorlagen sehen auf der Website genauso aus wie vorher.
 *
 * @phpstan-type Preset array{key: string, label: string, columns: int, widths: list<int>, markup: string}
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
            'markup' => (string) ($preset['markup'] ?? self::defaultMarkup($columns, 'fc-grid')),
        ];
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
                'markup' => self::defaultMarkup(count($widths), 'fc-grid--' . $key),
            ]);
        }

        return $out;
    }

    /**
     * Spalten einsetzen. Mehr Blöcke als Spalten im Raster: Sie landen in der letzten Spalte (es geht nichts verloren).
     *
     * @param Preset $preset
     * @param array<int, string> $columns Spalte (1–4) → HTML
     */
    public static function render(array $preset, array $columns): string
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

        return strtr($preset['markup'], $replace);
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
