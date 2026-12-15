<?php

/** @var rex_addon $this */
$addon = rex_addon::get('fluid_columns');

if ('post' === rex_request_method() && rex_csrf_token::factory('fluid_columns_settings')->isValid()) {
    $addon->setConfig('frontend_css', 1 === rex_post('frontend_css', 'int', 0));
    // Module, die nicht in Spalten stehen dürfen: per Schlüssel (bleibt beim Import auf andere Systeme gültig), sonst per ID
    $addon->setConfig('excluded_modules', array_values(array_unique(array_filter(array_map('strval', rex_post('excluded_modules', 'array', []))))));
    echo rex_view::success(rex_i18n::msg('fluid_columns_settings_saved'));
}

$checked = $addon->getConfig('frontend_css', true) ? ' checked' : '';
$content = '<div class="checkbox"><label><input type="checkbox" name="frontend_css" value="1"' . $checked . '> '
    . 'CSS für die mitgelieferten Raster auf der Website einbinden</label></div>'
    . '<p class="help-block">Nur nötig für Raster mit den Klassen <code>fc-grid</code>. Bringen die Raster ihr eigenes Markup mit '
    . '(zum Beispiel UIkit oder Bootstrap aus übernommenen Gridblock-Vorlagen), bleibt das aus. Eingebunden wird das CSS nur auf Seiten mit Spalten.</p>';

// Module für Spalten ausschließen
$excluded = array_map('strval', (array) $addon->getConfig('excluded_modules', []));
$rows = '';
foreach (rex_sql::factory()->getArray('SELECT id, `key`, name FROM ' . rex::getTable('module') . ' ORDER BY name') as $m) {
    $id = (int) $m['id'];
    if (\FriendsOfRedaxo\FluidColumns\Columns::isLayoutModule($id)) {
        continue;
    }
    $value = '' !== (string) $m['key'] ? (string) $m['key'] : (string) $id;
    $isChecked = in_array($value, $excluded, true) || in_array((string) $id, $excluded, true);
    $rows .= '<div class="checkbox"><label><input type="checkbox" name="excluded_modules[]" value="' . rex_escape($value) . '"' . ($isChecked ? ' checked' : '') . '> '
        . rex_escape(rex_i18n::translate((string) $m['name'], false)) . ' <small class="text-muted">' . rex_escape('' !== (string) $m['key'] ? (string) $m['key'] : 'ID ' . $id) . '</small></label></div>';
}
$content .= '<hr><h3>Nicht in Spalten</h3>'
    . '<p class="help-block">Diese Module lassen sich nicht in eine Spalte setzen: Sie fehlen bei „Block in Spalte … hinzufügen“ und im Menü „Spalte“, '
    . 'beim Ziehen nehmen die Spalten sie nicht an. Blöcke, die schon in Spalten stehen, bleiben dort und werden im Backend gekennzeichnet.</p>'
    . '<style>.fc-settings-modules{columns:2 280px}.fc-settings-modules .checkbox{margin-top:0;break-inside:avoid}</style>'
    . '<div class="fc-settings-modules">' . $rows . '</div>'
    . '<p class="help-block">Module können außerdem selbst erkennen, ob sie in einer Spalte stehen: <code>\\FriendsOfRedaxo\\FluidColumns\\Context::inColumn($this)</code> '
    . '(siehe Hilfe).</p>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', 'Einstellungen', false);
$fragment->setVar('body', $content, false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit">' . rex_i18n::msg('form_save') . '</button>', false);

echo '<form method="post">' . rex_csrf_token::factory('fluid_columns_settings')->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';
