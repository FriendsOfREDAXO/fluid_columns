<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex;
use rex_article_cache;
use rex_sql;

/**
 * Datenmodell wie in fluid: Ein Layout-Block ist ein normaler Slice mit dem Modul „Spalten“. Die Blöcke seiner Spalten
 * sind ebenfalls normale Slices und folgen direkt darauf; sie tragen in `fluid_col` die Nummer ihrer Spalte (1–4).
 * Die Gruppe endet beim ersten Slice ohne Spalte (fluid_col = 0) oder beim nächsten Layout.
 *
 *     Slice 10  Spalten (Raster 2-1)
 *     Slice 11  Text         fluid_col=1
 *     Slice 12  Bild         fluid_col=2
 *     Slice 13  Text         fluid_col=0  → wieder oben auf der Seite
 */
final class Columns
{
    public const MODULE_KEY = 'fluid_columns_layout';
    public const COLUMN = 'fluid_col';
    /** Eigene Spaltenbreiten eines Layouts in Einheiten des Rasters (z. B. „8,4“), leer = Breiten des Rasters */
    public const WIDTHS = 'fluid_widths';
    public const MAX_COLUMNS = 4;

    /** @var array<string, array<int, list<array<string, mixed>>>> */
    private static array $maps = [];

    private static ?int $layoutModuleId = null;

    public static function layoutModuleId(): int
    {
        if (null === self::$layoutModuleId) {
            $sql = rex_sql::factory();
            $sql->setQuery('SELECT id FROM ' . rex::getTable('module') . ' WHERE `key` = ?', [self::MODULE_KEY]);
            self::$layoutModuleId = $sql->getRows() ? (int) $sql->getValue('id') : 0;
        }

        return self::$layoutModuleId;
    }

    public static function isLayoutModule(int $moduleId): bool
    {
        return $moduleId > 0 && $moduleId === self::layoutModuleId();
    }

    /**
     * Slices eines Artikels je ctype, sortiert, mit Eltern-Layout (`parent`) und Spalte.
     *
     * @return array<int, list<array{id: int, ctype: int, priority: int, status: int, module_id: int, col: int, layout: bool, preset: string, widths: string, parent: int}>>
     */
    public static function map(int $articleId, int $clang, int $revision = 0): array
    {
        $key = $articleId . '.' . $clang . '.' . $revision;
        if (isset(self::$maps[$key])) {
            return self::$maps[$key];
        }

        $sql = rex_sql::factory();
        $rows = $sql->getArray(
            'SELECT id, ctype_id, priority, status, module_id, `' . self::COLUMN . '` AS col, `' . self::WIDTHS . '` AS widths, value1 FROM ' . rex::getTable('article_slice')
            . ' WHERE article_id = ? AND clang_id = ? AND revision = ? ORDER BY ctype_id, priority',
            [$articleId, $clang, $revision],
        );

        $map = [];
        $parent = 0;
        $prevCtype = null;
        foreach ($rows as $row) {
            $ctype = (int) $row['ctype_id'];
            if ($ctype !== $prevCtype) {
                $parent = 0;
                $prevCtype = $ctype;
            }
            $isLayout = self::isLayoutModule((int) $row['module_id']);
            $col = $isLayout ? 0 : max(0, (int) $row['col']);
            $entry = [
                'id' => (int) $row['id'],
                'ctype' => $ctype,
                'priority' => (int) $row['priority'],
                'status' => (int) $row['status'],
                'module_id' => (int) $row['module_id'],
                'col' => $col,
                'layout' => $isLayout,
                'preset' => $isLayout ? (string) $row['value1'] : '',
                'widths' => $isLayout ? (string) $row['widths'] : '',
                'parent' => 0,
            ];
            if ($isLayout) {
                $parent = $entry['id'];
            } elseif ($col > 0 && $parent > 0) {
                $entry['parent'] = $parent;
            } else {
                $parent = 0;
            }
            $map[$ctype][] = $entry;
        }

        return self::$maps[$key] = $map;
    }

    public static function forget(int $articleId, int $clang): void
    {
        foreach (array_keys(self::$maps) as $key) {
            if (str_starts_with($key, $articleId . '.' . $clang . '.')) {
                unset(self::$maps[$key]);
            }
        }
    }

    /** @return array<string, mixed>|null */
    public static function entry(int $articleId, int $clang, int $revision, int $sliceId): ?array
    {
        foreach (self::map($articleId, $clang, $revision) as $list) {
            foreach ($list as $entry) {
                if ($entry['id'] === $sliceId) {
                    return $entry;
                }
            }
        }

        return null;
    }

    /**
     * Blöcke eines Layouts in Reihenfolge (auch offline).
     *
     * @return list<array<string, mixed>>
     */
    public static function children(int $articleId, int $clang, int $revision, int $layoutId): array
    {
        $out = [];
        foreach (self::map($articleId, $clang, $revision) as $list) {
            foreach ($list as $entry) {
                if ($entry['parent'] === $layoutId) {
                    $out[] = $entry;
                }
            }
        }

        return $out;
    }

    /**
     * Hält die Gruppen stimmig, auch nach Kopieren, Einfügen (bloecks) oder Löschen:
     * - Block mit Spalte ohne Layout davor → wieder oben auf der Seite (Spalte 0); es geht nichts verloren
     * - Block ohne Spalte zwischen zwei Blöcken derselben Gruppe → in die Spalte des nächsten Blocks
     *
     * @return int Anzahl geänderter Slices
     */
    public static function heal(int $articleId, int $clang, int $revision = 0): int
    {
        $changes = [];
        foreach (self::map($articleId, $clang, $revision) as $list) {
            $n = count($list);
            for ($i = 0; $i < $n; ++$i) {
                $e = $list[$i];
                if ($e['col'] > 0 && 0 === $e['parent']) {
                    $changes[$e['id']] = 0;
                    continue;
                }
                if (0 === $e['col'] && !$e['layout'] && $i > 0 && $i + 1 < $n) {
                    $prev = $list[$i - 1];
                    $next = $list[$i + 1];
                    $prevInGroup = $prev['layout'] || $prev['parent'] > 0;
                    if ($prevInGroup && $next['col'] > 0 && !$next['layout']) {
                        $changes[$e['id']] = $next['col'];
                    }
                }
            }
        }

        foreach ($changes as $sliceId => $col) {
            self::writeColumn($sliceId, $col);
        }
        if ($changes) {
            self::forget($articleId, $clang);
            rex_article_cache::delete($articleId, $clang);
        }

        return count($changes);
    }

    public static function writeColumn(int $sliceId, int $col): void
    {
        $sql = rex_sql::factory();
        $sql->setTable(rex::getTable('article_slice'));
        $sql->setWhere(['id' => $sliceId]);
        $sql->setValue(self::COLUMN, max(0, min(self::MAX_COLUMNS, $col)));
        $sql->update();
    }

    public static function writeWidths(int $sliceId, string $widths): void
    {
        $sql = rex_sql::factory();
        $sql->setTable(rex::getTable('article_slice'));
        $sql->setWhere(['id' => $sliceId]);
        $sql->setValue(self::WIDTHS, $widths);
        $sql->update();
    }

    /** Name eines Moduls für Hinweise im Backend */
    public static function moduleName(int $moduleId): string
    {
        static $names = null;
        if (null === $names) {
            $names = [];
            foreach (rex_sql::factory()->getArray('SELECT id, name FROM ' . rex::getTable('module')) as $row) {
                $names[(int) $row['id']] = \rex_i18n::translate((string) $row['name']);
            }
        }

        return $names[$moduleId] ?? ('#' . $moduleId);
    }
}
