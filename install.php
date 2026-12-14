<?php

use FriendsOfRedaxo\FluidColumns\Columns;
use FriendsOfRedaxo\FluidColumns\Presets;

/** @var rex_addon $this */

// Spalte eines Blocks – direkt am Slice, damit Kopieren, Sprachen und Versionen sie mitnehmen
rex_sql_table::get(rex::getTable('article_slice'))
    ->ensureColumn(new rex_sql_column(Columns::COLUMN, 'tinyint(3) unsigned', false, '0'))
    // eigene Spaltenbreiten eines Layouts (Greifer im Backend), leer = Breiten des Rasters
    ->ensureColumn(new rex_sql_column(Columns::WIDTHS, 'varchar(64)', false, ''))
    ->ensure();

// Modul „Spalten“ (Schlüssel fluid_columns_layout): beim ersten Mal anlegen. Ein vorhandenes Modul bleibt, wie es ist –
// es darf im Projekt erweitert werden (eigene Felder ab REX_VALUE[2], z. B. für Section oder Container).
// Nur leere Ein- oder Ausgaben werden mit dem Standard gefüllt.
$input = "<?php echo \\FriendsOfRedaxo\\FluidColumns\\ModuleInput::render('REX_VALUE[1]'); ?>\n";
$output = "<?php echo \\FriendsOfRedaxo\\FluidColumns\\Layout::output(\$this); ?>\n";

$sql = rex_sql::factory();
$sql->setQuery('SELECT id, input, output FROM ' . rex::getTable('module') . ' WHERE `key` = ?', [Columns::MODULE_KEY]);
$module = rex_sql::factory();
$module->setTable(rex::getTable('module'));
if ($sql->getRows()) {
    $empty = false;
    if ('' === trim((string) $sql->getValue('input'))) {
        $module->setValue('input', $input);
        $empty = true;
    }
    if ('' === trim((string) $sql->getValue('output'))) {
        $module->setValue('output', $output);
        $empty = true;
    }
    if ($empty) {
        $module->setWhere(['id' => (int) $sql->getValue('id')]);
        $module->addGlobalUpdateFields();
        $module->update();
    }
} else {
    $module->setValue('name', 'Spalten');
    $module->setValue('key', Columns::MODULE_KEY);
    $module->setValue('input', $input);
    $module->setValue('output', $output);
    $module->addGlobalCreateFields();
    $module->addGlobalUpdateFields();
    $module->insert();
}
rex_module_cache::deleteKeyMapping();

if (!$this->hasConfig('presets')) {
    Presets::save(Presets::defaults());
}
if (!$this->hasConfig('frontend_css')) {
    $this->setConfig('frontend_css', true);
}
