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

    /** @var array<int, bool> */
    private static array $allowed = [];

    /**
     * Darf das Modul in einer Spalte stehen? Ausgeschlossen werden Module unter Spalten → Einstellungen
     * (gespeichert per Modul-Schlüssel, ohne Schlüssel per ID) oder per Extension Point:
     *
     *     rex_extension::register('FLUID_COLUMNS_MODULE_ALLOWED', static fn (rex_extension_point $ep) =>
     *         'hero' === $ep->getParam('module_key') ? false : $ep->getSubject());
     */
    public static function isAllowed(int $moduleId): bool
    {
        if (isset(self::$allowed[$moduleId])) {
            return self::$allowed[$moduleId];
        }
        $key = self::moduleKey($moduleId);
        $excluded = array_map('strval', (array) \rex_addon::get('fluid_columns')->getConfig('excluded_modules', []));
        $allowed = !self::isLayoutModule($moduleId) && !in_array('' !== $key ? $key : (string) $moduleId, $excluded, true) && !in_array((string) $moduleId, $excluded, true);

        return self::$allowed[$moduleId] = (bool) \rex_extension::registerPoint(new \rex_extension_point('FLUID_COLUMNS_MODULE_ALLOWED', $allowed, [
            'module_id' => $moduleId,
            'module_key' => $key,
        ]));
    }

    public static function moduleKey(int $moduleId): string
    {
        static $keys = null;
        if (null === $keys) {
            $keys = [];
            foreach (rex_sql::factory()->getArray('SELECT id, `key` FROM ' . rex::getTable('module')) as $row) {
                $keys[(int) $row['id']] = (string) $row['key'];
            }
        }

        return $keys[$moduleId] ?? '';
    }

    /**
     * Slices eines Artikels je ctype, sortiert, mit Eltern-Layout (`parent`) und Spalte.
     *
     * @return array<int, list<array{id: int, ctype: int, priority: int, status: int, module_id: int, col: int, layout: bool, preset: string, widths: string, parent: int}>>
     */
    public static function map(int $articleId, int $clang, int $revision = 0): array
    {
        // Vorschau eines Stands aus der Historie: Slices (mit deren IDs) aus der History-Tabelle, wie das History-Plugin
        $history = 0 === $revision ? self::historyDate() : '';
        $key = $articleId . '.' . $clang . '.' . $revision . ('' !== $history ? '.' . $history : '');
        if (isset(self::$maps[$key])) {
            return self::$maps[$key];
        }

        $sql = rex_sql::factory();
        $select = 'SELECT id, ctype_id, priority, status, module_id, `' . self::COLUMN . '` AS col, `' . self::WIDTHS . '` AS widths, value1 FROM ';
        if ('' !== $history) {
            $rows = $sql->getArray(
                $select . \rex_article_slice_history::getTable() . ' WHERE article_id = ? AND clang_id = ? AND revision = 0 AND history_date = ? ORDER BY ctype_id, priority',
                [$articleId, $clang, $history],
            );
        } else {
            $rows = $sql->getArray(
                $select . rex::getTable('article_slice') . ' WHERE article_id = ? AND clang_id = ? AND revision = ? ORDER BY ctype_id, priority',
                [$articleId, $clang, $revision],
            );
        }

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

    /** Datum des Stands, der gerade als Vorschau aus der Historie gezeigt wird (Website), sonst '' */
    public static function historyDate(): string
    {
        if (!rex::isFrontend() || !\rex_plugin::get('structure', 'history')->isAvailable()) {
            return '';
        }

        return rex_request('rex_history_date', 'string', '');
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
        // Der Reihe nach, mit den schon korrigierten Spalten: Ein Block ohne Spalte direkt im Anschluss an eine Gruppe,
        // gefolgt von einem Block mit Spalte, kommt in die Gruppe – die Blöcke dahinter bleiben dann in ihr
        // (früher wurden beide Regeln auf dem alten Stand geprüft: der eine kam hinein, der andere flog hinaus).
        $changes = [];
        $moves = [];
        foreach (self::map($articleId, $clang, $revision) as $list) {
            $inGroup = false;
            $n = count($list);
            for ($i = 0; $i < $n; ++$i) {
                $e = $list[$i];
                if ($e['layout']) {
                    $inGroup = true;
                    continue;
                }
                if ($e['col'] > 0) {
                    if (!$inGroup) {
                        $changes[$e['id']] = 0;
                    }
                    continue;
                }
                $next = $list[$i + 1] ?? null;
                if ($inGroup && $next && !$next['layout'] && $next['col'] > 0) {
                    if (!self::isAllowed($e['module_id'])) {
                        // ausgeschlossenes Modul zwischen Blöcken einer Gruppe: hinter die Gruppe statt in die Spalte
                        $moves[] = [$e['ctype'], $e['id']];
                        continue;
                    }
                    $changes[$e['id']] = $next['col'];
                    continue;
                }
                $inGroup = false;
            }
        }
        if ($moves) {
            self::snapshot($articleId, $clang, $revision, 'heal');
            $map = self::map($articleId, $clang, $revision);
            foreach ($moves as [$ctype, $id]) {
                $ids = array_column($map[$ctype] ?? [], 'id');
                $from = array_search($id, $ids, true);
                if (false === $from) {
                    continue;
                }
                // Ende der Gruppe: letzter Block mit Spalte direkt danach
                $to = $from;
                for ($j = $from + 1, $n = count($map[$ctype]); $j < $n; ++$j) {
                    $e = $map[$ctype][$j];
                    if ($e['layout'] || ($e['col'] <= 0 && !in_array($e['id'], array_column($moves, 1), true))) {
                        break;
                    }
                    $to = $j;
                }
                array_splice($ids, $from, 1);
                array_splice($ids, $to, 0, [$id]);
                $sql = rex_sql::factory();
                foreach ($ids as $p => $sid) {
                    $sql->setQuery('UPDATE ' . rex::getTable('article_slice') . ' SET priority = ? WHERE id = ?', [$p + 1, $sid]);
                }
                self::forget($articleId, $clang);
                $map = self::map($articleId, $clang, $revision);
            }
            rex_article_cache::delete($articleId, $clang);

            return count($moves) + self::heal($articleId, $clang, $revision);
        }

        if ($changes) {
            self::snapshot($articleId, $clang, $revision, 'heal');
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

    /**
     * Schnappschuss für die Historie (structure/history), bevor Spalten oder Reihenfolge direkt geändert werden –
     * wie der Core es bei Verschieben, Bearbeiten und Löschen macht. Nur für die Live-Version (wie im Core).
     */
    public static function snapshot(int $articleId, int $clang, int $revision, string $type): void
    {
        if (0 !== $revision || !\rex_plugin::get('structure', 'history')->isAvailable() || !rex::getUser()) {
            return;
        }
        \rex_article_slice_history::makeSnapshot($articleId, $clang, 'fluid_columns_' . $type);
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
