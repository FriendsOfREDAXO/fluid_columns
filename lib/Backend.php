<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex;
use rex_article;
use rex_article_content_editor;
use rex_be_controller;
use rex_context;
use rex_escape;
use rex_extension_point;
use rex_extension_point_slice_menu;
use rex_i18n;
use rex_sql;
use rex_template;

/**
 * Backend unter „Inhalte bearbeiten“: Markierung der Spaltenblöcke, Vorschau des Layouts mit „Block in Spalte …“,
 * Spalte wechseln, Verschieben ganzer Layouts.
 */
final class Backend
{
    private const SESSION_ADD = 'fluid_columns_add';

    public static function isEditPage(): bool
    {
        return rex::isBackend() && 'content/edit' === rex_be_controller::getCurrentPage();
    }

    // ----------------------------------------------------------------- Liste der Blöcke

    /** @param array<string, mixed> $entry */
    public static function markSlice(string $subject, array $entry, int $articleId, int $clang, int $revision): string
    {
        if ($entry['layout']) {
            $preset = Layout::preset((string) $entry['preset']);
            $attr = 'data-fc-layout="' . $entry['id'] . '" ';
            // Ziehen in den Spalten: neue Reihenfolge je Spalte speichern
            $attr .= 'data-fc-order="' . rex_escape(\rex_url::backendController(['page' => 'content/edit', 'fc_action' => 'order', 'slice_id' => $entry['id']] + \rex_api_fluid_columns::getUrlParams(), false)) . '" ';
            if (Presets::adjustable($preset)) {
                // Greifer in der Spaltenansicht: Breiten in Einheiten, Raster-Breiten fürs Zurücksetzen, Speicher-URL
                $api = \rex_url::backendController(['page' => 'content/edit', 'fc_action' => 'widths', 'slice_id' => $entry['id']] + \rex_api_fluid_columns::getUrlParams(), false);
                $attr .= 'data-fc-widths="' . implode(',', Presets::units($preset, $entry['widths'])) . '" data-fc-default="' . implode(',', Presets::defaultUnits($preset))
                    . '" data-fc-steps="' . $preset['steps'] . '" data-fc-api="' . rex_escape($api) . '" ';
            } else {
                $attr .= 'data-fc-widths="' . implode(',', $preset['widths']) . '" ';
            }
            $attr .= 'class="fc-be-layout ';
        } elseif ($entry['parent'] > 0) {
            $layout = Columns::entry($articleId, $clang, $revision, $entry['parent']);
            $preset = Layout::preset((string) ($layout['preset'] ?? ''));
            $col = min($entry['col'], $preset['columns']);
            $label = rex_i18n::rawMsg('fluid_columns_be_child_label', $col, $preset['columns']);
            if ($entry['col'] > $preset['columns']) {
                $label .= ' · ' . rex_i18n::rawMsg('fluid_columns_be_overflow', $entry['col']);
            }
            // Spalten-Block offline: seine Blöcke werden gedimmt (eigene Klasse, nicht rex-slice-offline, damit Bearbeiten-Dialog normal bleibt) – im Frontend fehlt die ganze Gruppe
            $parentOffline = 1 !== (int) ($layout['status'] ?? 1);
            if ($parentOffline) {
                $label .= ' · ' . rex_i18n::rawMsg('fluid_columns_be_parent_offline');
            }
            // Modul inzwischen für Spalten ausgeschlossen: bleibt stehen, wird aber gekennzeichnet
            $excluded = !Columns::isAllowed($entry['module_id']);
            if ($excluded) {
                $label .= ' · ' . rex_i18n::rawMsg('fluid_columns_be_excluded');
            }
            $attr = 'data-fc-parent="' . $entry['parent'] . '" data-fc-col="' . $col . '" data-fc-label="' . rex_escape($label) . '" class="fc-be-child fc-be-col-' . $col . ' '
                . ($parentOffline ? 'fc-be-parent-offline ' : '') . ($excluded ? 'fc-be-excluded ' : '');
        } elseif (!Columns::isAllowed($entry['module_id'])) {
            // nicht für Spalten: beim Ziehen keine Ablage in Spalten (bloecks-Ablageflächen)
            $attr = 'class="fc-be-excluded ';
        } else {
            return $subject;
        }

        return (string) preg_replace('/<li class="rex-slice/', '<li ' . $attr . 'rex-slice', $subject);
    }

    /** Vorschau des Layout-Blocks im Backend: Spalten mit ihren Blöcken und „Block hinzufügen“ je Spalte */
    public static function layoutPreview(int $articleId, int $clang, int $revision, int $layoutId, array $preset, rex_article_content_editor $editor): string
    {
        $children = Columns::children($articleId, $clang, $revision, $layoutId);
        $entry = Columns::entry($articleId, $clang, $revision, $layoutId);
        $widths = Presets::adjustable($preset) ? Presets::units($preset, (string) ($entry['widths'] ?? '')) : $preset['widths'];
        $byCol = array_fill(1, $preset['columns'], []);
        foreach ($children as $child) {
            $byCol[max(1, min($preset['columns'], $child['col']))][] = $child;
        }

        $ctype = (int) ($entry['ctype'] ?? 1);
        $insertBefore = self::sliceAfterGroup($articleId, $clang, $revision, $layoutId);
        $modules = self::allowedModules($editor, $ctype);

        $html = '<div class="fc-be-preview" data-fc-preview="' . $layoutId . '">';
        $html .= '<div class="fc-be-preview-head"><p class="fc-be-preview-title"><i class="rex-icon fa-columns" aria-hidden="true"></i> ' . rex_escape($preset['label'] ?: $preset['key']) . '</p>'
            . '<div class="btn-group btn-group-xs fc-be-toggle" role="group" aria-label="' . rex_escape(rex_i18n::msg('fluid_columns_be_view')) . '">'
            . '<button type="button" class="btn btn-default" data-fc-view="grid" aria-pressed="true"><i class="rex-icon fa-columns" aria-hidden="true"></i> ' . rex_i18n::msg('fluid_columns_be_view_grid') . '</button>'
            . '<button type="button" class="btn btn-default" data-fc-view="list" aria-pressed="false"><i class="rex-icon fa-bars" aria-hidden="true"></i> ' . rex_i18n::msg('fluid_columns_be_view_list') . '</button>'
            . '</div></div>';
        $html .= '<div class="fc-be-preview-cols">';
        foreach ($byCol as $col => $list) {
            $grow = $widths[$col - 1] ?? 1;
            $html .= '<div class="fc-be-preview-col fc-be-col-' . $col . '" data-fc-col="' . $col . '" style="flex-grow:' . (int) $grow . '">';
            $html .= '<strong>' . rex_escape(rex_i18n::rawMsg('fluid_columns_be_column', $col)) . '</strong>';
            if ($list) {
                $html .= '<ol>';
                foreach ($list as $child) {
                    $name = Columns::moduleName($child['module_id']);
                    $html .= '<li><a href="#slice' . $child['id'] . '">' . rex_escape($name) . '</a>'
                        . (1 !== $child['status'] ? ' <span class="label label-default">offline</span>' : '') . '</li>';
                }
                $html .= '</ol>';
            } else {
                $html .= '<p class="fc-be-empty">' . rex_i18n::msg('fluid_columns_be_empty') . '</p>';
            }
            if ($modules) {
                // Auswahl wie bei „Block hinzufügen“: Core-Fragment module_select.php – AddOns, die es ersetzen
                // (z. B. module_organizer mit seinem Dialog), greifen so auch hier
                $items = [];
                foreach ($modules as $module) {
                    $items[] = [
                        'id' => $module['id'],
                        'key' => $module['key'],
                        'title' => rex_escape($module['name']),
                        'href' => (new rex_context([
                            'page' => 'content/edit',
                            'article_id' => $articleId,
                            'clang' => $clang,
                            'ctype' => $ctype,
                            'category_id' => rex_article::get($articleId, $clang)?->getCategoryId() ?? 0,
                            'slice_id' => $insertBefore,
                            'function' => 'add',
                            'module_id' => $module['id'],
                            'fc_layout' => $layoutId,
                            'fc_col' => $col,
                        ]))->getUrl(),
                    ];
                }
                $fragment = new \rex_fragment();
                $fragment->setVar('block', true);
                // Schmale Spalten: Kurzform „+ Block“ (Umschaltung per Container-Query in backend.css), Langform bleibt für Screenreader
                $fragment->setVar('button_label', '<span class="fc-be-add-long">' . rex_escape(rex_i18n::rawMsg('fluid_columns_be_add', $col)) . '</span>'
                    . '<span class="fc-be-add-short" aria-hidden="true">' . rex_escape(rex_i18n::rawMsg('fluid_columns_be_add_short')) . '</span>', false);
                $fragment->setVar('items', $items, false);
                $html .= '<div class="fc-be-add" data-fc-add>' . $fragment->parse('module_select.php') . '</div>';
            }
            $html .= '</div>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /** @return list<array{id: int, key: string, name: string}> */
    private static function allowedModules(rex_article_content_editor $editor, int $ctype): array
    {
        $user = rex::requireUser();
        $out = [];
        foreach (rex_sql::factory()->getArray('SELECT id, `key`, name FROM ' . rex::getTable('module') . ' ORDER BY name') as $m) {
            $id = (int) $m['id'];
            if (!Columns::isAllowed($id) || !$user->getComplexPerm('modules')->hasPerm($id)) {
                continue;
            }
            if (!rex_template::hasModule($editor->template_attributes ?? [], $ctype, $id)) {
                continue;
            }
            $out[] = ['id' => $id, 'key' => (string) $m['key'], 'name' => rex_i18n::translate((string) $m['name'], false)];
        }

        return $out;
    }

    /** Erster Slice nach der Gruppe eines Layouts (gleicher ctype) – davor wird eingefügt; -1 = ans Ende */
    private static function sliceAfterGroup(int $articleId, int $clang, int $revision, int $layoutId): int
    {
        foreach (Columns::map($articleId, $clang, $revision) as $list) {
            $inGroup = false;
            foreach ($list as $e) {
                if ($e['id'] === $layoutId) {
                    $inGroup = true;
                    continue;
                }
                if ($inGroup && $e['parent'] !== $layoutId) {
                    return $e['id'];
                }
            }
            if ($inGroup) {
                return -1;
            }
        }

        return -1;
    }

    // ----------------------------------------------------------------- Einfügen

    /** „Block in Spalte N“ gewählt: merken, bis der neue Block gespeichert ist */
    public static function rememberAddIntent(): void
    {
        $col = rex_get('fc_col', 'int', 0);
        $layout = rex_get('fc_layout', 'int', 0);
        if ($col > 0 && $layout > 0 && 'add' === rex_get('function', 'string')) {
            rex_set_session(self::SESSION_ADD, [
                'article_id' => rex_get('article_id', 'int'),
                'clang' => rex_get('clang', 'int'),
                'layout' => $layout,
                'col' => min(Columns::MAX_COLUMNS, $col),
                'time' => time(),
            ]);
        }
    }

    /** EP SLICE_ADDED: neuer Block bekommt seine Spalte (gewählt oder vom nächsten Block der Gruppe) */
    public static function sliceAdded(rex_extension_point $ep): void
    {
        $sliceId = (int) $ep->getParam('slice_id');
        $articleId = (int) $ep->getParam('article_id');
        $clang = (int) $ep->getParam('clang');
        $revision = self::revisionOf($sliceId);

        $intent = rex_session(self::SESSION_ADD, 'array', []);
        rex_unset_session(self::SESSION_ADD);

        Columns::forget($articleId, $clang);
        $col = 0;
        if ($intent && (int) $intent['article_id'] === $articleId && (int) $intent['clang'] === $clang && time() - (int) $intent['time'] < 3600) {
            $col = (int) $intent['col'];
        } else {
            // vor einem Block einer Spalte eingefügt → in dieselbe Spalte
            foreach (Columns::map($articleId, $clang, $revision) as $list) {
                foreach ($list as $i => $e) {
                    if ($e['id'] === $sliceId) {
                        $next = $list[$i + 1] ?? null;
                        if ($next && $next['parent'] > 0) {
                            $col = $next['col'];
                        }
                    }
                }
            }
        }
        if ($col > 0 && Columns::isAllowed((int) $ep->getParam('module_id'))) {
            Columns::writeColumn($sliceId, $col);
            Columns::forget($articleId, $clang);
        }
        Columns::heal($articleId, $clang, $revision);
        \rex_article_cache::delete($articleId, $clang);
    }

    /** EP STRUCTURE_CONTENT_BEFORE_SLICES / SLICE_DELETED: Gruppen stimmig halten */
    public static function heal(rex_extension_point $ep): mixed
    {
        $articleId = (int) $ep->getParam('article_id');
        $clang = (int) ($ep->getParam('clang') ?? $ep->getParam('clang_id'));
        $revision = (int) ($ep->getParam('article_revision') ?? $ep->getParam('slice_revision') ?? 0);
        if ($articleId > 0) {
            Columns::forget($articleId, $clang);
            Columns::heal($articleId, $clang, $revision);
        }

        return $ep->getSubject();
    }

    public static function revisionOf(int $sliceId): int
    {
        $sql = rex_sql::factory();
        $sql->setQuery('SELECT revision FROM ' . rex::getTable('article_slice') . ' WHERE id = ?', [$sliceId]);

        return $sql->getRows() ? (int) $sql->getValue('revision') : 0;
    }

    // ----------------------------------------------------------------- Menü der Blöcke

    /** EP SLICE_MENU: Spalte wechseln, aus den Spalten lösen; Verschieben in Artikeln mit Layouts gruppenweise */
    public static function sliceMenu(rex_extension_point_slice_menu $ep): void
    {
        $articleId = $ep->getArticleId();
        $clang = $ep->getClangId();
        $sliceId = $ep->getSliceId();
        $revision = self::revisionOf($sliceId);
        $map = Columns::map($articleId, $clang, $revision);

        $hasLayout = false;
        $list = [];
        $index = null;
        foreach ($map as $ctypeList) {
            foreach ($ctypeList as $i => $e) {
                $hasLayout = $hasLayout || $e['layout'];
                if ($e['id'] === $sliceId) {
                    $list = $ctypeList;
                    $index = $i;
                }
            }
        }
        if (!$hasLayout || null === $index || !$ep->hasPerm()) {
            return;
        }
        $entry = $list[$index];

        $context = $ep->getContext();
        $url = static fn (array $params): string => $context->getUrl($params + \rex_api_fluid_columns::getUrlParams()) . '#slice' . $sliceId;

        // Verschieben: ganze Layouts bzw. innerhalb der Spalte
        $ep->setMenuMoveupAction(self::moveAction($ep->getMenuMoveupAction(), $url(['fc_action' => 'move', 'fc_dir' => 'up', 'slice_id' => $sliceId])));
        $ep->setMenuMovedownAction(self::moveAction($ep->getMenuMovedownAction(), $url(['fc_action' => 'move', 'fc_dir' => 'down', 'slice_id' => $sliceId])));

        if ($entry['layout']) {
            $delete = $ep->getMenuDeleteAction();
            if ($delete) {
                $delete['attributes']['data-confirm'] = rex_i18n::msg('fluid_columns_be_delete_layout');
                $ep->setMenuDeleteAction($delete);
            }

            return;
        }

        $actions = [];
        if ($entry['parent'] > 0) {
            $layout = Columns::entry($articleId, $clang, $revision, $entry['parent']);
            $preset = Layout::preset((string) ($layout['preset'] ?? ''));
            for ($c = 1; $c <= $preset['columns']; ++$c) {
                if ($c === $entry['col'] || !Columns::isAllowed($entry['module_id'])) {
                    continue;
                }
                $actions[] = self::button(rex_i18n::rawMsg('fluid_columns_be_to_col', $c), $url(['fc_action' => 'col', 'fc_col' => $c, 'slice_id' => $sliceId]), 'fa-columns', false, true);
            }
            $actions[] = self::button(rex_i18n::msg('fluid_columns_be_release'), $url(['fc_action' => 'col', 'fc_col' => 0, 'slice_id' => $sliceId]), 'fa-level-up', true, true);
        } elseif ($index > 0 && ($list[$index - 1]['layout'] || $list[$index - 1]['parent'] > 0) && Columns::isAllowed($entry['module_id'])) {
            // Block direkt nach einem Layout: kann in dessen Spalten wandern
            $layoutId = $list[$index - 1]['layout'] ? $list[$index - 1]['id'] : $list[$index - 1]['parent'];
            $layout = Columns::entry($articleId, $clang, $revision, $layoutId);
            $preset = Layout::preset((string) ($layout['preset'] ?? ''));
            for ($c = 1; $c <= $preset['columns']; ++$c) {
                $actions[] = self::button(rex_i18n::rawMsg('fluid_columns_be_to_col', $c), $url(['fc_action' => 'col', 'fc_col' => $c, 'slice_id' => $sliceId]), 'fa-columns', false, true);
            }
        }
        if ($actions) {
            $ep->addAdditionalActions($actions);
        }
    }

    private static function moveAction(array $action, string $url): array
    {
        if (!$action) {
            return $action;
        }
        $action['url'] = $url;

        return $action;
    }

    /**
     * @param bool $column Spaltenzuordnung: im Browser fasst backend.js diese Knöpfe zu einem Dropdown zusammen
     */
    private static function button(string $label, string $url, string $icon, bool $iconOnly = false, bool $column = false): array
    {
        $attributes = ['class' => ['btn-default', 'fc-be-btn'], 'title' => $label];
        if ($column) {
            $attributes['class'][] = 'fc-be-col';
            $attributes['data-fc-colmenu'] = rex_i18n::msg('fluid_columns_be_col_menu');
        }

        return [
            'label' => '<i class="rex-icon ' . $icon . '" aria-hidden="true"></i>' . ($iconOnly ? '<span class="sr-only">' . rex_escape($label) . '</span>' : ' ' . rex_escape($label)),
            'url' => $url,
            'attributes' => $attributes,
        ];
    }
}
