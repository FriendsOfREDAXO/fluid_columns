<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex_article_cache;
use rex_extension;
use rex_extension_point;
use rex_view;

/**
 * Zusammenspiel mit bloecks (Kopieren, Ausschneiden, Einfügen, Drag & Drop).
 *
 * Ein Spalten-Layout und seine Blöcke bleiben dabei immer beisammen:
 * - Kopieren/Ausschneiden eines Layouts nimmt seine Blöcke mit
 * - ein Layout wird nie mitten in eine andere Gruppe eingefügt
 * - ein einzeln eingefügter Block übernimmt die Spalte am Zielort
 * - beim Ziehen laufen die Blöcke mit ihrem Layout mit
 */
final class Bloecks
{
    /** bloecks ab 5.4.0 kennt die Extension Points für zusammengehörige Slices */
    public static function supportsGroups(): bool
    {
        return class_exists(\FriendsOfRedaxo\Bloecks\Clipboard::class);
    }

    public static function register(): void
    {
        rex_view::setJsProperty('fluid_columns_bloecks_groups', self::supportsGroups());
        if (!self::supportsGroups()) {
            // älteres bloecks: Layout nicht kopieren/ausschneiden (die Blöcke kämen nicht mit)
            rex_extension::register('STRUCTURE_CONTENT_SLICE_MENU', static function (rex_extension_point $ep) {
                if (!Columns::isLayoutModule((int) $ep->getParam('module_id'))) {
                    return null;
                }

                return array_values(array_filter((array) $ep->getSubject(), static function ($button): bool {
                    $class = implode(' ', (array) ($button['attributes']['class'] ?? []));

                    return !str_contains($class, 'bloecks-copy') && !str_contains($class, 'bloecks-cut');
                }));
            }, rex_extension::LATE);

            return;
        }

        rex_extension::register('BLOECKS_CLIPBOARD_SLICES', self::clipboardSlices(...));
        rex_extension::register('BLOECKS_PASTE_PRIORITY', self::pastePriority(...));
        rex_extension::register('BLOECKS_SLICES_PASTED', self::slicesPasted(...));
        rex_extension::register('BLOECKS_UPDATE_ORDER', self::updateOrder(...));
    }

    /** Layout → Layout und seine Blöcke */
    public static function clipboardSlices(rex_extension_point $ep): array
    {
        $ids = (array) $ep->getSubject();
        if (!Columns::isLayoutModule((int) $ep->getParam('module_id'))) {
            return $ids;
        }

        $children = Columns::children((int) $ep->getParam('article_id'), (int) $ep->getParam('clang_id'), (int) $ep->getParam('revision'), (int) $ep->getParam('slice_id'));
        foreach ($children as $child) {
            $ids[] = $child['id'];
        }

        return $ids;
    }

    /** Ein Layout landet nie mitten in einer Gruppe, sondern hinter ihr */
    public static function pastePriority(rex_extension_point $ep): int
    {
        $priority = (int) $ep->getSubject();
        Columns::snapshot((int) $ep->getParam('article_id'), (int) $ep->getParam('clang_id'), (int) $ep->getParam('revision'), 'bloecks_paste');
        if (!self::containsLayout((array) $ep->getParam('slices'))) {
            return $priority;
        }

        $list = Columns::map((int) $ep->getParam('article_id'), (int) $ep->getParam('clang_id'), (int) $ep->getParam('revision'))[(int) $ep->getParam('ctype_id')] ?? [];
        $parent = 0;
        foreach ($list as $entry) {
            if ($entry['priority'] === $priority) {
                $parent = $entry['parent'];
                break;
            }
        }
        if (0 === $parent) {
            return $priority;
        }

        // hinter den letzten Block dieser Gruppe
        foreach ($list as $entry) {
            if ($entry['parent'] === $parent) {
                $priority = $entry['priority'] + 1;
            }
        }

        return $priority;
    }

    /** Einzelne Blöcke übernehmen die Spalte am Zielort (oder keine, außerhalb einer Gruppe) */
    public static function slicesPasted(rex_extension_point $ep): void
    {
        $articleId = (int) $ep->getParam('article_id');
        $clang = (int) $ep->getParam('clang_id');
        $revision = (int) $ep->getParam('revision');
        $newIds = array_map('intval', (array) $ep->getSubject());

        Columns::forget($articleId, $clang);
        if (!self::containsLayout((array) $ep->getParam('slices'))) {
            $list = Columns::map($articleId, $clang, $revision)[(int) $ep->getParam('ctype_id')] ?? [];
            $byTarget = self::columnAtTarget($list, (int) $ep->getParam('target_slice_id'), (string) $ep->getParam('position'), $newIds);
            foreach ($list as $i => $entry) {
                if (in_array($entry['id'], $newIds, true)) {
                    Columns::writeColumn($entry['id'], $byTarget ?? self::columnAt($list, $i, $newIds));
                }
            }
            Columns::forget($articleId, $clang);
        }

        Columns::heal($articleId, $clang, $revision);
        rex_article_cache::delete($articleId, $clang);
    }

    /** Blöcke folgen beim Ziehen immer ihrem Layout, in ihrer bisherigen Reihenfolge */
    public static function updateOrder(rex_extension_point $ep): array
    {
        $order = array_map('intval', (array) $ep->getSubject());
        $articleId = (int) $ep->getParam('article_id');
        $clang = (int) $ep->getParam('clang_id');
        Columns::snapshot($articleId, $clang, Backend::revisionOf($order[0] ?? 0), 'bloecks_order');

        $entries = [];
        $children = [];
        foreach (Columns::map($articleId, $clang, Backend::revisionOf($order[0] ?? 0)) as $list) {
            foreach ($list as $entry) {
                $entries[$entry['id']] = $entry;
                if ($entry['parent'] > 0) {
                    $children[$entry['parent']][] = $entry['id'];
                }
            }
        }
        if (!$children && !array_filter($entries, static fn (array $e): bool => $e['layout'])) {
            return $order;
        }

        // Spaltenansicht mit Ablageflächen: Blöcke in Spalten werden mitgezogen, die Spalte kommt aus der Ablagefläche
        $zones = (array) $ep->getParam('dropzones', []);
        if (array_filter($order, static fn (int $id): bool => ($entries[$id]['parent'] ?? 0) > 0)) {
            if (self::columnsFromZones($order, $entries, $zones)) {
                Columns::forget($articleId, $clang);
            }

            return $order;
        }

        $out = [];
        foreach ($order as $id) {
            if (($entries[$id]['parent'] ?? 0) > 0) {
                continue; // kommt mit seinem Layout
            }
            $out[] = $id;
            foreach ($children[$id] ?? [] as $childId) {
                $out[] = $childId;
            }
        }

        return $out;
    }

    /**
     * Spalte je Block aus seiner Ablagefläche (fluid_columns:<layout>:<spalte>); nur direkt hinter dem eigenen Layout,
     * sonst außerhalb der Spalten.
     *
     * @param list<int> $order
     * @param array<int, array<string, mixed>> $entries
     * @param array<int|string, string> $zones
     */
    private static function columnsFromZones(array $order, array $entries, array $zones): bool
    {
        $layout = 0;
        $changed = false;
        foreach ($order as $id) {
            $entry = $entries[$id] ?? null;
            if (null === $entry) {
                continue;
            }
            if ($entry['layout']) {
                $layout = $id;
                continue;
            }
            $col = 0;
            if ($layout > 0 && preg_match('/^fluid_columns:(\d+):(\d+)$/', (string) ($zones[$id] ?? ''), $m) && (int) $m[1] === $layout
                && Columns::isAllowed($entry['module_id'])) {
                $col = (int) $m[2];
            }
            if (0 === $col) {
                $layout = 0;
            }
            if ($col !== $entry['col']) {
                Columns::writeColumn($id, $col);
                $changed = true;
            }
        }

        return $changed;
    }

    /** @param list<array<string, mixed>> $slices */
    private static function containsLayout(array $slices): bool
    {
        foreach ($slices as $data) {
            if (Columns::isLayoutModule((int) ($data['module_id'] ?? 0))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Spalte für einen eingefügten Block an Position $i: wie der Block davor,
     * direkt hinter einem Layout wie der Block danach (sonst Spalte 1), außerhalb einer Gruppe keine.
     *
     * @param list<array<string, mixed>> $list
     * @param list<int> $newIds
     */
    /**
     * Spalte nach dem Ziel des Einfügens (bloecks „Darüber“/„Darunter“): wie der Zielblock; unter einem Layout
     * dessen erste Spalte, über einem Layout keine. null = kein Ziel (am Ende), dann nach den Nachbarn.
     *
     * @param list<array<string, mixed>> $list
     * @param list<int> $newIds
     */
    private static function columnAtTarget(array $list, int $targetId, string $position, array $newIds): ?int
    {
        foreach ($list as $i => $entry) {
            if ($entry['id'] !== $targetId || !$targetId) {
                continue;
            }
            if ($entry['parent'] > 0) {
                return $entry['col'];
            }
            if ($entry['layout'] && 'before' !== $position) {
                // direkt unter dem Layout: wie der Block danach (sonst Spalte 1)
                return self::columnAt($list, $i + 1, $newIds);
            }

            return 0;
        }

        return null;
    }

    private static function columnAt(array $list, int $i, array $newIds): int
    {
        // vorherigen bestehenden Block suchen (frisch eingefügte davor überspringen)
        $j = $i - 1;
        while ($j >= 0 && in_array($list[$j]['id'], $newIds, true)) {
            --$j;
        }
        if ($j < 0) {
            return 0;
        }
        $prev = $list[$j];
        if ($prev['parent'] > 0) {
            return $prev['col'];
        }
        if (!$prev['layout']) {
            return 0;
        }

        $k = $i + 1;
        while ($k < count($list) && in_array($list[$k]['id'], $newIds, true)) {
            ++$k;
        }

        return isset($list[$k]) && !$list[$k]['layout'] && $list[$k]['col'] > 0 ? $list[$k]['col'] : 1;
    }
}
