<?php

use FriendsOfRedaxo\FluidColumns\Columns;

/** @var rex_addon $this */

// Solange Layouts oder Spaltenblöcke existieren, nicht deinstallieren: Sonst stünden alle Blöcke untereinander
// und das Modul „Spalten“ fände seine Klassen nicht mehr.
$sql = rex_sql::factory();
$moduleId = Columns::layoutModuleId();
$sql->setQuery(
    'SELECT COUNT(*) n FROM ' . rex::getTable('article_slice') . ' WHERE module_id = ? OR `' . Columns::COLUMN . '` > 0',
    [$moduleId],
);
if ((int) $sql->getValue('n') > 0) {
    throw new rex_functional_exception(rex_i18n::msg('fluid_columns_uninstall_in_use', (int) $sql->getValue('n')));
}

if ($moduleId) {
    rex_sql::factory()->setQuery('DELETE FROM ' . rex::getTable('module') . ' WHERE id = ?', [$moduleId]);
    rex_module_cache::deleteKeyMapping();
}
rex_sql_table::get(rex::getTable('article_slice'))->removeColumn(Columns::COLUMN)->removeColumn(Columns::WIDTHS)->ensure();
