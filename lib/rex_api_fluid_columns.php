<?php

use FriendsOfRedaxo\FluidColumns\Columns;
use FriendsOfRedaxo\FluidColumns\Layout;
use FriendsOfRedaxo\FluidColumns\Presets;

/**
 * Backend: Spalte eines Blocks wechseln, aus den Spalten lösen, Blöcke und ganze Layouts verschieben,
 * Spaltenbreiten eines Layouts speichern (Greifer, per fetch – Antwort als JSON).
 *
 * @internal
 */
class rex_api_fluid_columns extends rex_api_function
{
    protected $published = false;

    /** Alle Aktionen ändern Inhalte: nur mit gültigem Token (Links und Greifer bringen es über getUrlParams() mit) */
    protected function requiresCsrfProtection(): bool
    {
        return true;
    }

    public function execute(): rex_api_result
    {
        if (!in_array(rex_request('fc_action', 'string'), ['widths', 'order'], true)) {
            return $this->run();
        }
        try {
            $result = $this->run();
            $data = ['ok' => true, 'message' => $result->getMessage(), 'widths' => $this->widths];
            $status = rex_response::HTTP_OK;
        } catch (rex_api_exception $e) {
            $data = ['ok' => false, 'message' => $e->getMessage()];
            $status = rex_response::HTTP_BAD_REQUEST;
        }
        rex_response::cleanOutputBuffers();
        rex_response::setStatus($status);
        rex_response::sendJson($data);
        exit;
    }

    /** @var list<int> gespeicherte Breiten (für die JSON-Antwort) */
    private array $widths = [];

    private function run(): rex_api_result
    {
        $sliceId = rex_request('slice_id', 'int');
        $sql = rex_sql::factory();
        $sql->setQuery('SELECT * FROM ' . rex::getTable('article_slice') . ' WHERE id = ?', [$sliceId]);
        if (1 !== $sql->getRows()) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_not_found'));
        }
        $articleId = (int) $sql->getValue('article_id');
        $clang = (int) $sql->getValue('clang_id');
        $revision = (int) $sql->getValue('revision');
        $moduleId = (int) $sql->getValue('module_id');

        $user = rex::requireUser();
        $article = rex_article::get($articleId, $clang);
        if (!$article || !$user->getComplexPerm('structure')->hasCategoryPerm($article->getCategoryId())
            || !$user->getComplexPerm('modules')->hasPerm($moduleId)) {
            throw new rex_api_exception(rex_i18n::msg('no_rights_to_this_function'));
        }

        // Arbeitsversion aktiv: Live-Version nur mit Recht darauf (wie im Core)
        if (0 === $revision && rex_plugin::get('structure', 'version')->isAvailable() && !$user->hasPerm('version[live_version]')) {
            throw new rex_api_exception(rex_i18n::msg('no_rights_to_this_function'));
        }

        Columns::forget($articleId, $clang);
        $action = rex_request('fc_action', 'string');
        if (in_array($action, ['widths', 'col', 'move', 'order'], true)) {
            Columns::snapshot($articleId, $clang, $revision, $action);
        }
        if ('widths' === $action) {
            $message = $this->saveWidths($user, $articleId, $clang, $revision, $sliceId, rex_request('fc_widths', 'string', ''));
            rex_article_cache::delete($articleId, $clang);

            return new rex_api_result(true, $message);
        }
        if ('order' === $action) {
            $message = $this->order($articleId, $clang, $revision, $sliceId, rex_request('fc_order', 'string', ''));
        } elseif ('col' === $action) {
            $message = $this->column($articleId, $clang, $revision, $sliceId, rex_request('fc_col', 'int', 0));
        } elseif ('move' === $action) {
            $message = $this->move($articleId, $clang, $revision, $sliceId, 'up' === rex_request('fc_dir', 'string') ? -1 : 1);
        } else {
            throw new rex_api_exception('unknown action');
        }

        Columns::forget($articleId, $clang);
        Columns::heal($articleId, $clang, $revision);
        rex_article_cache::delete($articleId, $clang);

        return new rex_api_result(true, $message);
    }

    private function saveWidths(rex_user $user, int $articleId, int $clang, int $revision, int $sliceId, string $widths): string
    {
        $entry = Columns::entry($articleId, $clang, $revision, $sliceId);
        if (!$entry || !$entry['layout']) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_not_found'));
        }
        $preset = Layout::preset((string) $entry['preset']);
        if (!Presets::adjustable($preset)) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_not_adjustable'));
        }
        $units = Presets::parseUnits($preset, $widths);
        if ('' !== trim($widths) && null === $units) {
            throw new rex_api_exception(rex_i18n::rawMsg('fluid_columns_api_invalid_widths', $preset['steps']));
        }
        // Breiten des Rasters werden nicht gespeichert: Ändert sich das Raster, folgt der Block
        if ($units === Presets::defaultUnits($preset)) {
            $units = null;
        }
        Columns::writeWidths($sliceId, $units ? implode(',', $units) : '');
        $this->widths = $units ?? Presets::defaultUnits($preset);

        return $units ? rex_i18n::rawMsg('fluid_columns_api_widths_saved', implode(' · ', array_map(static fn (int $u): string => $u . '/' . $preset['steps'], $units)))
            : rex_i18n::msg('fluid_columns_api_widths_reset');
    }

    /**
     * Ziehen in den Spalten: neue Reihenfolge und Spalte aller Blöcke eines Spalten-Blocks.
     * Erwartet JSON {"1": [ids], "2": [ids], …}; es müssen genau die Blöcke dieses Spalten-Blocks sein.
     */
    private function order(int $articleId, int $clang, int $revision, int $layoutId, string $json): string
    {
        [$list, $index] = $this->locate($articleId, $clang, $revision, $layoutId);
        if (!$list[$index]['layout']) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_not_found'));
        }
        $preset = Layout::preset((string) $list[$index]['preset']);
        $children = array_column(Columns::children($articleId, $clang, $revision, $layoutId), 'id');

        $data = json_decode($json, true);
        $new = [];
        $cols = [];
        foreach (is_array($data) ? $data : [] as $col => $ids) {
            $col = (int) $col;
            if ($col < 1 || $col > $preset['columns'] || !is_array($ids)) {
                throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_order_changed'));
            }
            foreach ($ids as $id) {
                $new[] = (int) $id;
                $cols[(int) $id] = $col;
            }
        }
        $a = $new;
        $b = $children;
        sort($a);
        sort($b);
        if (!$new || $a !== $b) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_order_changed'));
        }

        // die Blöcke einer Gruppe stehen direkt hinter ihrem Spalten-Block
        $ids = array_column($list, 'id');
        array_splice($ids, $index + 1, count($children), $new);
        $this->writeOrder($ids);
        foreach ($cols as $id => $col) {
            Columns::writeColumn($id, $col);
        }

        return rex_i18n::msg('slice_moved');
    }

    private function column(int $articleId, int $clang, int $revision, int $sliceId, int $col): string
    {
        [$list, $index] = $this->locate($articleId, $clang, $revision, $sliceId);
        $entry = $list[$index];
        if ($entry['layout']) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_no_nesting'));
        }

        if (0 === $col) {
            if ($entry['parent'] > 0) {
                // ans Ende der Gruppe, dann ohne Spalte → steht direkt unter dem Layout
                $ids = array_column($list, 'id');
                $last = $index;
                foreach ($list as $i => $e) {
                    if ($e['parent'] === $entry['parent']) {
                        $last = $i;
                    }
                }
                array_splice($ids, $index, 1);
                array_splice($ids, $last, 0, [$sliceId]);
                $this->writeOrder($ids);
            }
            Columns::writeColumn($sliceId, 0);

            return rex_i18n::msg('fluid_columns_api_released');
        }

        if (!Columns::isAllowed($entry['module_id'])) {
            throw new rex_api_exception(rex_i18n::rawMsg('fluid_columns_api_not_allowed', Columns::moduleName($entry['module_id'])));
        }
        $inGroup = $entry['parent'] > 0
            || ($index > 0 && ($list[$index - 1]['layout'] || $list[$index - 1]['parent'] > 0));
        if (!$inGroup) {
            throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_not_after_layout'));
        }
        Columns::writeColumn($sliceId, $col);

        return rex_i18n::rawMsg('fluid_columns_api_moved_to', $col);
    }

    private function move(int $articleId, int $clang, int $revision, int $sliceId, int $dir): string
    {
        [$list, $index] = $this->locate($articleId, $clang, $revision, $sliceId);
        $entry = $list[$index];
        $ids = array_column($list, 'id');

        if ($entry['parent'] > 0) {
            // innerhalb der Spalte: mit dem vorigen/nächsten Block derselben Spalte tauschen
            $siblings = [];
            foreach ($list as $i => $e) {
                if ($e['parent'] === $entry['parent'] && $e['col'] === $entry['col']) {
                    $siblings[] = $i;
                }
            }
            $pos = array_search($index, $siblings, true);
            $other = $siblings[$pos + $dir] ?? null;
            if (null === $other) {
                throw new rex_api_exception(rex_i18n::msg('slice_moved_error'));
            }
            [$ids[$index], $ids[$other]] = [$ids[$other], $ids[$index]];
            $this->writeOrder($ids);

            return rex_i18n::msg('slice_moved');
        }

        // oben auf der Seite: Einheiten (Layout mit seinen Blöcken oder einzelner Block) tauschen
        $units = [];
        $unitOf = null;
        foreach ($list as $e) {
            if ($e['parent'] > 0) {
                $units[count($units) - 1][] = $e['id'];
                continue;
            }
            $units[] = [$e['id']];
            if ($e['id'] === $sliceId) {
                $unitOf = count($units) - 1;
            }
        }
        $target = $unitOf + $dir;
        if (null === $unitOf || !isset($units[$target])) {
            throw new rex_api_exception(rex_i18n::msg('slice_moved_error'));
        }
        [$units[$unitOf], $units[$target]] = [$units[$target], $units[$unitOf]];
        $this->writeOrder(array_merge(...$units));

        return rex_i18n::msg('slice_moved');
    }

    /** @return array{0: list<array<string, mixed>>, 1: int} */
    private function locate(int $articleId, int $clang, int $revision, int $sliceId): array
    {
        foreach (Columns::map($articleId, $clang, $revision) as $list) {
            foreach ($list as $i => $e) {
                if ($e['id'] === $sliceId) {
                    return [$list, $i];
                }
            }
        }
        throw new rex_api_exception(rex_i18n::msg('fluid_columns_api_not_found'));
    }

    /** @param list<int> $ids Slices eines ctypes in neuer Reihenfolge */
    private function writeOrder(array $ids): void
    {
        $sql = rex_sql::factory();
        foreach (array_values($ids) as $i => $id) {
            $sql->setQuery('UPDATE ' . rex::getTable('article_slice') . ' SET priority = ? WHERE id = ?', [$i + 1, $id]);
        }
    }
}
