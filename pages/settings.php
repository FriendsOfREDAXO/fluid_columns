<?php

/** @var rex_addon $this */
$addon = rex_addon::get('fluid_columns');

if ('post' === rex_request_method() && rex_csrf_token::factory('fluid_columns_settings')->isValid()) {
    $addon->setConfig('frontend_css', 1 === rex_post('frontend_css', 'int', 0));
    echo rex_view::success(rex_i18n::msg('fluid_columns_settings_saved'));
}

$checked = $addon->getConfig('frontend_css', true) ? ' checked' : '';
$content = '<div class="checkbox"><label><input type="checkbox" name="frontend_css" value="1"' . $checked . '> '
    . 'CSS für die mitgelieferten Raster auf der Website einbinden</label></div>'
    . '<p class="help-block">Nur nötig für Raster mit den Klassen <code>fc-grid</code>. Bringen die Raster ihr eigenes Markup mit '
    . '(zum Beispiel UIkit oder Bootstrap aus übernommenen Gridblock-Vorlagen), bleibt das aus. Eingebunden wird das CSS nur auf Seiten mit Spalten.</p>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', 'Einstellungen', false);
$fragment->setVar('body', $content, false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit">' . rex_i18n::msg('form_save') . '</button>', false);

echo '<form method="post">' . rex_csrf_token::factory('fluid_columns_settings')->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';
