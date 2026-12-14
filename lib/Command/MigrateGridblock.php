<?php

namespace FriendsOfRedaxo\FluidColumns\Command;

use FriendsOfRedaxo\FluidColumns\Columns;
use FriendsOfRedaxo\FluidColumns\Presets;
use rex;
use rex_article_cache;
use rex_article_content;
use rex_console_command;
use rex_sql;
use rex_sql_column;
use rex_sql_table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

/**
 * Gridblock → fluid_columns: Jeder Gridblock wird zum Layout-Block „Spalten“, seine Inhaltsmodule werden echte
 * Slices direkt dahinter (mit Spalte). Die Vorlagen von Gridblock werden als Raster mit demselben HTML übernommen,
 * damit sich auf der Website nichts ändert.
 *
 *     bin/console fluid_columns:migrate-gridblock            Probelauf: was würde passieren
 *     bin/console fluid_columns:migrate-gridblock --run      umstellen, danach Ausgabe vorher/nachher vergleichen
 *     bin/console fluid_columns:migrate-gridblock --rollback zurück auf den Stand vor der Umstellung
 */
final class MigrateGridblock extends rex_console_command
{
    private const BACKUP = 'fluid_columns_gridblock_backup';
    private const RENDER = 'fluid_columns_gridblock_render';
    private const IDENTIFIER = 'GRID_MODULE_IDENTIFIER';

    private SymfonyStyle $io;

    protected function configure(): void
    {
        $this
            ->setDescription('Gridblock-Slices in Layouts mit echten Spaltenblöcken umwandeln (ohne Änderung auf der Website)')
            ->addOption('run', null, InputOption::VALUE_NONE, 'Umstellung ausführen (sonst nur Probelauf)')
            ->addOption('compare', null, InputOption::VALUE_NONE, 'Ausgabe jetzt mit dem Stand vor der Umstellung vergleichen')
            ->addOption('rollback', null, InputOption::VALUE_NONE, 'Umstellung rückgängig machen')
            ->addOption('module', null, InputOption::VALUE_REQUIRED, 'ID des Gridblock-Moduls (Standard: automatisch)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = $this->getStyle($input, $output);

        if (!Columns::layoutModuleId()) {
            $this->io->error('Das Modul „Spalten“ (fluid_columns_layout) fehlt. AddOn fluid_columns neu installieren.');

            return 1;
        }

        if ($input->getOption('rollback')) {
            return $this->rollback();
        }
        if ($input->getOption('compare')) {
            return $this->compare();
        }

        $moduleIds = $input->getOption('module') ? [(int) $input->getOption('module')] : $this->gridblockModules();
        if (!$moduleIds) {
            $this->io->success('Kein Gridblock-Modul gefunden – nichts zu tun.');

            return 0;
        }

        [$plans, $presets, $errors] = $this->plan($moduleIds);
        $this->report($plans, $presets);

        if ($errors) {
            $this->io->error(array_merge(['Umstellung nicht möglich:'], $errors));

            return 1;
        }
        if (!$plans) {
            $this->io->success('Keine Gridblock-Slices vorhanden.');

            return 0;
        }
        if (!$input->getOption('run')) {
            $this->io->note('Probelauf – nichts geändert. Zum Umstellen: --run');

            return 0;
        }

        return $this->migrate($plans, $presets);
    }

    /** @return list<int> */
    private function gridblockModules(): array
    {
        $rows = rex_sql::factory()->getArray(
            'SELECT id FROM ' . rex::getTable('module') . ' WHERE input LIKE ? OR output LIKE ?',
            ['%' . self::IDENTIFIER . '%', '%' . self::IDENTIFIER . '%'],
        );

        return array_map(static fn ($r) => (int) $r['id'], $rows);
    }

    /**
     * @param list<int> $moduleIds
     * @return array{0: list<array<string, mixed>>, 1: array<string, array<string, mixed>>, 2: list<string>}
     */
    private function plan(array $moduleIds): array
    {
        $errors = [];
        $templates = [];
        $templateTable = rex::getTable('1620_gridtemplates');
        if (rex_sql_table::get($templateTable)->exists()) {
            foreach (rex_sql::factory()->getArray('SELECT * FROM ' . $templateTable) as $t) {
                $templates[(int) $t['id']] = $t;
            }
        }

        $existingModules = [];
        foreach (rex_sql::factory()->getArray('SELECT id FROM ' . rex::getTable('module')) as $m) {
            $existingModules[(int) $m['id']] = true;
        }

        $in = implode(',', array_map('intval', $moduleIds));
        $slices = rex_sql::factory()->getArray(
            'SELECT * FROM ' . rex::getTable('article_slice') . ' WHERE module_id IN (' . $in . ') ORDER BY article_id, clang_id, revision, ctype_id, priority',
        );

        $plans = [];
        $presets = [];
        foreach ($slices as $slice) {
            $id = (int) $slice['id'];
            $template = json_decode((string) $slice['value17'], true) ?: [];
            $templateId = (int) ($template['selectedTemplate'] ?? 0);
            $settings = trim((string) $slice['value20']);
            if ('' !== $settings && !in_array($settings, ['[]', '{}', 'null'], true)) {
                $errors[] = "Slice $id: Inhaltseinstellungen (contentsettings, value20) gesetzt – bitte zuerst prüfen.";
            }
            if (!isset($templates[$templateId])) {
                $errors[] = "Slice $id: Vorlage $templateId fehlt in rex_1620_gridtemplates.";
                continue;
            }

            $key = 'gridblock-' . $templateId;
            if (!isset($presets[$key])) {
                $t = $templates[$templateId];
                $markup = (string) $t['template'];
                if (str_contains($markup, '<?')) {
                    $errors[] = "Vorlage $templateId „{$t['title']}“ enthält PHP – bitte von Hand als Raster anlegen.";
                }
                $rest = preg_replace('/REX_GRID\[\s*(?:id=)?\d+\s*\]/', '', $markup);
                if (preg_match('/REX_[A-Z_]+/', (string) $rest, $m)) {
                    $errors[] = "Vorlage $templateId „{$t['title']}“ nutzt {$m[0]} – bitte von Hand als Raster anlegen.";
                }
                $preview = json_decode((string) $t['preview'], true) ?: [];
                $widths = array_map(static fn ($c) => max(1, (int) ($c['width'] ?? 1)), (array) ($preview['columns'] ?? []));
                $presets[$key] = Presets::normalize([
                    'key' => $key,
                    'label' => (string) $t['title'],
                    'columns' => (int) $t['columns'],
                    'widths' => $widths,
                    'markup' => (string) preg_replace('/REX_GRID\[\s*(?:id=)?(\d+)\s*\]/', '{{col$1}}', $markup),
                ]);
            }

            $modules = json_decode((string) $slice['value19'], true) ?: [];
            $children = [];
            for ($col = 1; $col <= (int) $templates[$templateId]['columns']; ++$col) {
                $values = json_decode((string) ($slice['value' . $col] ?? ''), true) ?: [];
                foreach ((array) ($modules[$col] ?? []) as $uid => $info) {
                    $uid = trim((string) $uid, "'");
                    if (!is_array($info)) {
                        $info = ['id' => (int) $info, 'status' => 1];
                    }
                    $moduleId = (int) ($info['id'] ?? 0);
                    if ($moduleId <= 0) {
                        continue;
                    }
                    if (!isset($existingModules[$moduleId])) {
                        $errors[] = "Slice $id, Spalte $col: Modul $moduleId existiert nicht mehr.";
                        continue;
                    }
                    $data = (array) ($values[$uid] ?? []);
                    foreach (array_keys((array) ($data['VALUE'] ?? [])) as $k) {
                        if (str_contains((string) $k, 'MBLOCK')) {
                            $errors[] = "Slice $id, Spalte $col: mblock-Daten ($k) – bitte von Hand prüfen.";
                        }
                    }
                    $children[] = [
                        'col' => $col,
                        'module_id' => $moduleId,
                        'status' => (int) ($info['status'] ?? 1),
                        'fields' => $this->fields($data),
                    ];
                }
            }

            $plans[] = ['slice' => $slice, 'preset' => $key, 'children' => $children];
        }

        return [$plans, $presets, $errors];
    }

    /**
     * Gridblock speichert je Inhaltsmodul VALUE/MEDIA/MEDIALIST/LINK/LINKLIST; Arrays (MForm) als JSON wie der Core.
     *
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function fields(array $data): array
    {
        $map = ['VALUE' => ['value', 20], 'MEDIA' => ['media', 10], 'MEDIALIST' => ['medialist', 10], 'LINK' => ['link', 10], 'LINKLIST' => ['linklist', 10]];
        $fields = [];
        foreach ($map as $group => [$prefix, $max]) {
            foreach ((array) ($data[$group] ?? []) as $n => $value) {
                $n = (int) $n;
                if ($n < 1 || $n > $max) {
                    continue;
                }
                $fields[$prefix . $n] = is_array($value) ? (string) json_encode($value) : (string) $value;
            }
        }

        return $fields;
    }

    /**
     * @param list<array<string, mixed>> $plans
     * @param array<string, array<string, mixed>> $presets
     */
    private function report(array $plans, array $presets): void
    {
        $this->io->title('Gridblock → fluid_columns');
        $rows = [];
        foreach ($presets as $key => $p) {
            $rows[] = [$key, $p['label'], $p['columns'], implode(' / ', $p['widths'])];
        }
        $this->io->section('Raster (aus den Gridblock-Vorlagen, gleiches HTML)');
        $this->io->table(['Schlüssel', 'Name', 'Spalten', 'Breiten'], $rows);

        $rows = [];
        foreach ($plans as $plan) {
            $s = $plan['slice'];
            $list = array_map(
                static fn ($c) => $c['col'] . ':' . Columns::moduleName($c['module_id']) . ($c['status'] ? '' : ' (offline)'),
                $plan['children'],
            );
            $rows[] = [$s['id'], $s['article_id'] . '/' . $s['clang_id'] . ($s['revision'] ? ' r' . $s['revision'] : ''), $s['status'] ? 'online' : 'offline', $plan['preset'], implode("\n", $list)];
        }
        $this->io->section(count($plans) . ' Gridblock-Slices');
        $this->io->table(['Slice', 'Artikel/Sprache', 'Status', 'Raster', 'Blöcke (Spalte:Modul)'], $rows);
    }

    /**
     * @param list<array<string, mixed>> $plans
     * @param array<string, array<string, mixed>> $presets
     */
    private function migrate(array $plans, array $presets): int
    {
        $this->ensureBackupTable();

        $all = Presets::all();
        foreach ($presets as $key => $preset) {
            $all[$key] ??= $preset;
        }
        Presets::save($all);

        // Ausgabe vorher je Artikel/Sprache/ctype (wie auf der Website)
        $articles = [];
        foreach ($plans as $plan) {
            $s = $plan['slice'];
            if (0 === (int) $s['revision']) {
                $articles[$s['article_id'] . '.' . $s['clang_id']] = [(int) $s['article_id'], (int) $s['clang_id']];
            }
        }
        $before = [];
        foreach ($articles as $k => [$a, $c]) {
            $before[$k] = $this->renderArticle($a, $c);
        }

        $layoutModule = Columns::layoutModuleId();
        $columns = array_flip(array_column(rex_sql::showColumns(rex::getTable('article_slice')), 'name'));
        $sql = rex_sql::factory();
        $sql->beginTransaction();
        try {
            // von hinten nach vorne, damit die Positionen der übrigen Gridblocks stimmen
            foreach (array_reverse($plans) as $plan) {
                $s = $plan['slice'];
                $id = (int) $s['id'];
                $n = count($plan['children']);
                $where = 'article_id = ? AND clang_id = ? AND ctype_id = ? AND revision = ?';
                $params = [(int) $s['article_id'], (int) $s['clang_id'], (int) $s['ctype_id'], (int) $s['revision']];

                if ($n > 0) {
                    rex_sql::factory()->setQuery(
                        'UPDATE ' . rex::getTable('article_slice') . ' SET priority = priority + ? WHERE ' . $where . ' AND priority > ?',
                        array_merge([$n], $params, [(int) $s['priority']]),
                    );
                }

                $created = [];
                foreach ($plan['children'] as $i => $child) {
                    $ins = rex_sql::factory();
                    $ins->setTable(rex::getTable('article_slice'));
                    $ins->setValue('article_id', (int) $s['article_id']);
                    $ins->setValue('clang_id', (int) $s['clang_id']);
                    $ins->setValue('ctype_id', (int) $s['ctype_id']);
                    $ins->setValue('revision', (int) $s['revision']);
                    $ins->setValue('priority', (int) $s['priority'] + $i + 1);
                    $ins->setValue('module_id', $child['module_id']);
                    $ins->setValue('status', $child['status']);
                    $ins->setValue(Columns::COLUMN, $child['col']);
                    foreach ($child['fields'] as $field => $value) {
                        if (isset($columns[$field])) {
                            $ins->setValue($field, $value);
                        }
                    }
                    $ins->setValue('createdate', $s['createdate']);
                    $ins->setValue('createuser', $s['createuser']);
                    $ins->setValue('updatedate', date('Y-m-d H:i:s'));
                    $ins->setValue('updateuser', 'fluid_columns');
                    $ins->insert();
                    $created[] = (int) $ins->getLastId();
                }

                $upd = rex_sql::factory();
                $upd->setTable(rex::getTable('article_slice'));
                $upd->setWhere(['id' => $id]);
                $upd->setValue('module_id', $layoutModule);
                $upd->setValue('value1', $plan['preset']);
                for ($i = 2; $i <= 20; ++$i) {
                    $upd->setValue('value' . $i, null);
                }
                $upd->setValue(Columns::COLUMN, 0);
                $upd->setValue('updatedate', date('Y-m-d H:i:s'));
                $upd->setValue('updateuser', 'fluid_columns');
                $upd->update();

                $bak = rex_sql::factory();
                $bak->setTable(rex::getTable(self::BACKUP));
                $bak->setValue('slice_id', $id);
                $bak->setValue('article_id', (int) $s['article_id']);
                $bak->setValue('clang_id', (int) $s['clang_id']);
                $bak->setValue('slice_row', json_encode($s, JSON_UNESCAPED_UNICODE));
                $bak->setValue('children', json_encode($created));
                $bak->setValue('createdate', date('Y-m-d H:i:s'));
                $bak->insert();
            }
            $sql->commit();
        } catch (Throwable $e) {
            $sql->rollBack();
            $this->io->error('Abgebrochen, nichts geändert: ' . $e->getMessage());

            return 1;
        }

        $templates = $this->allowLayoutInTemplates($this->moduleIdsOf($plans), $layoutModule);
        if ($templates) {
            $this->io->writeln('Modul „Spalten“ in Templates erlaubt, in denen Gridblock erlaubt war: ' . implode(', ', $templates));
        }

        foreach ($articles as [$a, $c]) {
            Columns::forget($a, $c);
            rex_article_cache::delete($a, $c);
        }

        // Ausgabe vorher speichern; verglichen wird in einem neuen Prozess (--compare), damit Zähler und Zwischenspeicher
        // von Modulen und Projektcode (z. B. fortlaufende Anker-IDs) das Ergebnis nicht verfälschen
        $store = rex_sql::factory();
        $store->setQuery('DELETE FROM ' . rex::getTable(self::RENDER));
        foreach ($articles as $k => [$a, $c]) {
            foreach ($before[$k] as $ctype => $html) {
                $ins = rex_sql::factory();
                $ins->setTable(rex::getTable(self::RENDER));
                $ins->setValue('article_id', $a);
                $ins->setValue('clang_id', $c);
                $ins->setValue('ctype_id', $ctype);
                $ins->setValue('html', $html);
                $ins->insert();
            }
        }

        $this->io->success(count($plans) . ' Gridblocks umgestellt.');
        $this->io->note([
            'Jetzt die Ausgabe vergleichen: fluid_columns:migrate-gridblock --compare',
            'Zurück auf den alten Stand: fluid_columns:migrate-gridblock --rollback',
        ]);

        return 0;
    }

    private function compare(): int
    {
        $table = rex::getTable(self::RENDER);
        if (!rex_sql_table::get($table)->exists()) {
            $this->io->success('Nichts zu vergleichen.');

            return 0;
        }
        $rows = rex_sql::factory()->getArray('SELECT * FROM ' . $table . ' ORDER BY article_id, clang_id, ctype_id');
        $now = [];
        $diffs = 0;
        foreach ($rows as $row) {
            $a = (int) $row['article_id'];
            $c = (int) $row['clang_id'];
            $now[$a . '.' . $c] ??= $this->renderArticle($a, $c);
            $old = $this->normalize((string) $row['html']);
            $new = $this->normalize($now[$a . '.' . $c][(int) $row['ctype_id']] ?? '');
            if ($old !== $new) {
                ++$diffs;
                $this->io->warning("Artikel $a (Sprache $c, ctype {$row['ctype_id']}): Ausgabe weicht ab");
                $this->io->writeln($this->firstDiff($old, $new));
            }
        }
        if ($diffs) {
            $this->io->error("$diffs von " . count($rows) . ' Ausgaben weichen ab.');

            return 2;
        }
        $this->io->success(count($rows) . ' Ausgaben (Artikel je ctype) sind identisch mit dem Stand vor der Umstellung.');

        return 0;
    }

    /**
     * @param list<array<string, mixed>> $plans
     * @return list<int>
     */
    private function moduleIdsOf(array $plans): array
    {
        return array_values(array_unique(array_map(static fn ($p) => (int) $p['slice']['module_id'], $plans)));
    }

    /**
     * Wo Templates ihre Module einschränken: „Spalten“ überall dort erlauben, wo Gridblock erlaubt war.
     * Der alte Stand der Templates bleibt für --rollback gespeichert.
     *
     * @param list<int> $gridModules
     * @return list<string> geänderte Templates
     */
    private function allowLayoutInTemplates(array $gridModules, int $layoutModule): array
    {
        $addon = \rex_addon::get('fluid_columns');
        $backup = (array) $addon->getConfig('gridblock_template_backup', []);
        $changed = [];
        foreach (rex_sql::factory()->getArray('SELECT id, name, attributes FROM ' . rex::getTable('template')) as $t) {
            $attributes = json_decode((string) $t['attributes'], true);
            if (!is_array($attributes) || !isset($attributes['modules']) || !is_array($attributes['modules'])) {
                continue;
            }
            $touched = false;
            foreach ($attributes['modules'] as $ctype => $list) {
                if (!is_array($list) || !empty($list['all'])) {
                    continue;
                }
                $ids = array_map('intval', array_filter($list, static fn ($k) => 'all' !== $k, ARRAY_FILTER_USE_KEY));
                if (array_intersect($gridModules, $ids) && !in_array($layoutModule, $ids, true)) {
                    $attributes['modules'][$ctype][] = (string) $layoutModule;
                    $touched = true;
                }
            }
            if ($touched) {
                $backup[(int) $t['id']] ??= (string) $t['attributes'];
                $upd = rex_sql::factory();
                $upd->setTable(rex::getTable('template'));
                $upd->setWhere(['id' => (int) $t['id']]);
                $upd->setValue('attributes', json_encode($attributes));
                $upd->update();
                \rex_template_cache::delete((int) $t['id']);
                $changed[] = $t['name'] . ' [' . $t['id'] . ']';
            }
        }
        $addon->setConfig('gridblock_template_backup', $backup);

        return $changed;
    }

    private function restoreTemplates(): void
    {
        $addon = \rex_addon::get('fluid_columns');
        foreach ((array) $addon->getConfig('gridblock_template_backup', []) as $id => $attributes) {
            $upd = rex_sql::factory();
            $upd->setTable(rex::getTable('template'));
            $upd->setWhere(['id' => (int) $id]);
            $upd->setValue('attributes', (string) $attributes);
            $upd->update();
            \rex_template_cache::delete((int) $id);
        }
        $addon->removeConfig('gridblock_template_backup');
    }

    private function rollback(): int
    {
        $table = rex::getTable(self::BACKUP);
        if (!rex_sql_table::get($table)->exists()) {
            $this->io->success('Keine Umstellung gespeichert.');

            return 0;
        }
        $rows = rex_sql::factory()->getArray('SELECT * FROM ' . $table . ' ORDER BY id DESC');
        $sql = rex_sql::factory();
        $sql->beginTransaction();
        try {
            foreach ($rows as $row) {
                $children = json_decode((string) $row['children'], true) ?: [];
                if ($children) {
                    rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('article_slice') . ' WHERE id IN (' . implode(',', array_map('intval', $children)) . ')');
                }
                $orig = json_decode((string) $row['slice_row'], true) ?: [];
                $upd = rex_sql::factory();
                $upd->setTable(rex::getTable('article_slice'));
                $upd->setWhere(['id' => (int) $row['slice_id']]);
                foreach ($orig as $field => $value) {
                    if ('id' !== $field) {
                        $upd->setValue($field, $value);
                    }
                }
                $upd->update();
                // Verschiebung der Umstellung genau zurücknehmen (in umgekehrter Reihenfolge)
                if ($children) {
                    rex_sql::factory()->setQuery(
                        'UPDATE ' . rex::getTable('article_slice') . ' SET priority = priority - ? WHERE article_id = ? AND clang_id = ? AND ctype_id = ? AND revision = ? AND priority > ?',
                        [count($children), (int) $orig['article_id'], (int) $orig['clang_id'], (int) $orig['ctype_id'], (int) $orig['revision'], (int) $orig['priority']],
                    );
                }
                rex_sql::factory()->setQuery('DELETE FROM ' . $table . ' WHERE id = ?', [(int) $row['id']]);
                rex_article_cache::delete((int) $row['article_id'], (int) $row['clang_id']);
            }
            $sql->commit();
        } catch (Throwable $e) {
            $sql->rollBack();
            $this->io->error('Abgebrochen, nichts geändert: ' . $e->getMessage());

            return 1;
        }
        rex_sql::factory()->setQuery('DROP TABLE IF EXISTS ' . rex::getTable(self::RENDER));
        $this->restoreTemplates();
        $this->io->success(count($rows) . ' Gridblocks wiederhergestellt.');

        return 0;
    }

    private function ensureBackupTable(): void
    {
        rex_sql_table::get(rex::getTable(self::BACKUP))
            ->ensurePrimaryIdColumn()
            ->ensureColumn(new rex_sql_column('slice_id', 'int(10) unsigned'))
            ->ensureColumn(new rex_sql_column('article_id', 'int(10) unsigned'))
            ->ensureColumn(new rex_sql_column('clang_id', 'int(10) unsigned'))
            ->ensureColumn(new rex_sql_column('slice_row', 'longtext'))
            ->ensureColumn(new rex_sql_column('children', 'text'))
            ->ensureColumn(new rex_sql_column('createdate', 'datetime'))
            ->ensure();
        rex_sql_table::get(rex::getTable(self::RENDER))
            ->ensurePrimaryIdColumn()
            ->ensureColumn(new rex_sql_column('article_id', 'int(10) unsigned'))
            ->ensureColumn(new rex_sql_column('clang_id', 'int(10) unsigned'))
            ->ensureColumn(new rex_sql_column('ctype_id', 'int(10) unsigned'))
            ->ensureColumn(new rex_sql_column('html', 'longtext'))
            ->ensure();
    }

    /**
     * Inhalt eines Artikels je ctype so, wie die Website ihn ausgibt (Frontend-Modus, auch offline Artikel).
     *
     * @return array<int, string>
     */
    private function renderArticle(int $articleId, int $clang): array
    {
        $wasBackend = rex::isBackend();
        $hadRequest = rex::hasProperty('request');
        rex::setProperty('redaxo', false);
        if (!$hadRequest) {
            rex::setProperty('request', \Symfony\Component\HttpFoundation\Request::create('/'));
        }
        $_SERVER['REMOTE_ADDR'] ??= '127.0.0.1';
        $out = [];
        try {
            rex_article_cache::delete($articleId, $clang);
            $ctypes = rex_sql::factory()->getArray(
                'SELECT DISTINCT ctype_id FROM ' . rex::getTable('article_slice') . ' WHERE article_id = ? AND clang_id = ? AND revision = 0',
                [$articleId, $clang],
            );
            foreach ($ctypes as $row) {
                $ctype = (int) $row['ctype_id'];
                $content = new rex_article_content($articleId, $clang);
                $out[$ctype] = (string) $content->getArticle($ctype);
            }
        } finally {
            rex::setProperty('redaxo', $wasBackend);
            if (!$hadRequest) {
                rex::removeProperty('request');
            }
        }

        return $out;
    }

    private function normalize(string $html): string
    {
        // Werte, die bei jedem Aufruf neu entstehen (CSRF-Token und Zeitstempel von Formularen)
        $html = (string) preg_replace('/(name="[^"]*_csrf_token[^"]*"[^>]*value=")[^"]*"/', '$1…"', $html);
        $html = (string) preg_replace('/(id="[^"]*_csrf_token"\s+value=")[^"]*"/', '$1…"', $html);
        $html = (string) preg_replace('/value="\d{4}-\d\d-\d\d \d\d:\d\d:\d\d"/', 'value="…"', $html);
        $html = (string) preg_replace('/(_microtime"[^>]*value=")[^"]*"/', '$1…"', $html);
        $html = (string) preg_replace('/nonce="[^"]*"/', 'nonce="…"', $html);
        $html = (string) preg_replace('/>\s+</', '><', $html);

        return trim((string) preg_replace('/\s+/', ' ', $html));
    }

    private function firstDiff(string $old, string $new): string
    {
        $len = min(strlen($old), strlen($new));
        $i = 0;
        while ($i < $len && $old[$i] === $new[$i]) {
            ++$i;
        }
        $from = max(0, $i - 120);

        return '  vorher:  …' . substr($old, $from, 300) . "…\n  nachher: …" . substr($new, $from, 300) . '…';
    }
}
