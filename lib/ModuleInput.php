<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex_escape;
use rex_i18n;

/** Eingabe des Moduls „Spalten“: Raster wählen (Karten mit Vorschau der Spaltenbreiten) */
final class ModuleInput
{
    public static function render(string $current): string
    {
        $current = html_entity_decode($current, ENT_QUOTES);
        $presets = Presets::all();
        if (!$presets) {
            return '<p class="alert alert-warning">' . rex_i18n::msg('fluid_columns_input_no_presets') . '</p>';
        }
        if (!isset($presets[$current])) {
            $current = (string) array_key_first($presets);
        }

        $html = '<fieldset class="fc-input"><legend>' . rex_i18n::msg('fluid_columns_input_legend') . '</legend>';
        $html .= '<div class="fc-input-presets">';
        foreach ($presets as $key => $preset) {
            $id = 'fc-preset-' . rex_escape($key);
            $html .= '<label class="fc-input-preset" for="' . $id . '">';
            $html .= '<input type="radio" id="' . $id . '" name="REX_INPUT_VALUE[1]" value="' . rex_escape($key) . '"' . ($key === $current ? ' checked' : '') . '>';
            $html .= '<span class="fc-input-bars" aria-hidden="true">';
            foreach ($preset['widths'] as $w) {
                $html .= '<span style="flex-grow:' . max(1, (int) $w) . '"></span>';
            }
            $html .= '</span><span class="fc-input-label">' . rex_escape($preset['label'] ?: $key);
            if (Presets::adjustable($preset)) {
                $html .= ' <span class="fc-input-adjustable" title="' . rex_escape(rex_i18n::msg('fluid_columns_input_adjustable')) . '">↔<span class="sr-only"> ' . rex_i18n::msg('fluid_columns_input_adjustable') . '</span></span>';
            }
            $html .= '</span></label>';
        }
        $html .= '</div>';
        $html .= '<p class="help-block">' . rex_i18n::msg('fluid_columns_input_help') . '</p>';

        if (array_filter($presets, Presets::adjustable(...))) {
            // Breiten auch ohne Maus: als Zahlen (dieselben Werte wie die Greifer in der Spaltenansicht)
            $stored = self::storedWidths();
            $html .= '<div class="form-group fc-input-widths"><label for="fc-widths">' . rex_i18n::msg('fluid_columns_input_widths') . '</label>'
                . '<input type="hidden" name="fc_widths_sent" value="1">'
                . '<input class="form-control" type="text" id="fc-widths" name="fc_widths" value="' . rex_escape($stored) . '" inputmode="numeric" autocomplete="off" aria-describedby="fc-widths-help" placeholder="' . rex_escape(rex_i18n::msg('fluid_columns_input_widths_placeholder')) . '">'
                . '<p class="help-block" id="fc-widths-help">' . rex_i18n::msg('fluid_columns_input_widths_help') . '</p></div>';
        }

        return $html . '</fieldset>';
    }

    /** Eigene Breiten des Blocks, der gerade bearbeitet wird (beim Hinzufügen leer) */
    private static function storedWidths(): string
    {
        $sliceId = rex_request('slice_id', 'int', 0);
        if ('edit' !== rex_request('function', 'string') || $sliceId < 1) {
            return '';
        }
        $sql = \rex_sql::factory();
        $sql->setQuery('SELECT `' . Columns::WIDTHS . '` FROM ' . \rex::getTable('article_slice') . ' WHERE id = ?', [$sliceId]);

        return $sql->getRows() ? (string) $sql->getValue(Columns::WIDTHS) : '';
    }

    /**
     * EP SLICE_UPDATED / SLICE_ADDED: Breiten aus dem Formular übernehmen. Leer = Breiten des Rasters;
     * passt die Eingabe nicht zum (evtl. neu gewählten) Raster, gelten die Breiten des Rasters und es gibt einen Hinweis.
     */
    public static function saveWidths(\rex_extension_point $ep): string
    {
        $info = (string) $ep->getSubject();
        if (!rex_post('fc_widths_sent', 'bool', false) || !Columns::isLayoutModule((int) $ep->getParam('module_id'))) {
            return $info;
        }
        $sliceId = (int) $ep->getParam('slice_id');
        $sql = \rex_sql::factory();
        $sql->setQuery('SELECT value1 FROM ' . \rex::getTable('article_slice') . ' WHERE id = ?', [$sliceId]);
        if (!$sql->getRows()) {
            return $info;
        }
        $preset = Layout::preset((string) $sql->getValue('value1'));
        $input = trim(rex_post('fc_widths', 'string', ''));
        $units = Presets::parseUnits($preset, $input);
        if ($units === Presets::defaultUnits($preset)) {
            $units = null;
        }
        Columns::writeWidths($sliceId, $units ? implode(',', $units) : '');
        \rex_article_cache::delete((int) $ep->getParam('article_id'), (int) ($ep->getParam('clang') ?? $ep->getParam('clang_id')));

        if ('' !== $input && null === Presets::parseUnits($preset, $input)) {
            $hint = Presets::adjustable($preset)
                ? rex_i18n::rawMsg('fluid_columns_api_invalid_widths', $preset['steps'])
                : rex_i18n::msg('fluid_columns_api_not_adjustable');
            $info .= ' ' . $hint;
        }

        return $info;
    }
}
