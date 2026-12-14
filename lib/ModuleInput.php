<?php

namespace KLXM\FluidColumns;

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
            $html .= '</span><span class="fc-input-label">' . rex_escape($preset['label'] ?: $key) . '</span></label>';
        }
        $html .= '</div>';
        $html .= '<p class="help-block">' . rex_i18n::msg('fluid_columns_input_help') . '</p>';

        return $html . '</fieldset>';
    }
}
