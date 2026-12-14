<?php

use KLXM\FluidColumns\Presets;

$usage = Presets::usage();

if ('post' === rex_request_method() && rex_csrf_token::factory('fluid_columns_presets')->isValid()) {
    $posted = rex_post('presets', 'array', []);
    $new = [];
    $error = '';
    foreach ($posted as $row) {
        $preset = Presets::normalize((array) $row);
        if ('' === $preset['key']) {
            continue;
        }
        if (!empty($row['delete'])) {
            if (($usage[$preset['key']] ?? 0) > 0) {
                $error .= rex_view::warning('Raster „' . rex_escape($preset['key']) . '“ wird noch verwendet und bleibt erhalten.');
            } else {
                continue;
            }
        }
        $new[$preset['key']] = $preset;
    }
    Presets::save($new);
    echo $error . rex_view::success(rex_i18n::msg('fluid_columns_presets_saved'));
}

$presets = Presets::all();
$presets['__new'] = ['key' => '', 'label' => '', 'columns' => 2, 'widths' => [1, 1], 'markup' => Presets::defaultMarkup(2, 'fc-grid--1-1')];

$body = '<p>Ein Raster legt fest, wie viele Spalten ein Block „Spalten“ hat und welches HTML auf der Website entsteht. '
    . 'Die Spalten stehen im HTML als <code>{{col1}}</code> bis <code>{{col4}}</code>. Die Breiten dienen nur der Vorschau im Backend. '
    . 'Ein Raster in Verwendung lässt sich nicht löschen; sein Schlüssel bleibt fest.</p>';

$i = 0;
foreach ($presets as $key => $p) {
    $isNew = '__new' === $key;
    $n = 'presets[' . $i++ . ']';
    $used = $usage[$p['key']] ?? 0;
    $body .= '<fieldset class="fc-preset-edit"><legend>' . ($isNew ? 'Neues Raster' : rex_escape($p['label'] ?: $p['key']) . ' <small>(' . $used . '× verwendet)</small>') . '</legend>';
    $body .= '<div class="row">';
    $body .= '<div class="col-sm-3"><label>Schlüssel</label><input class="form-control" name="' . $n . '[key]" value="' . rex_escape($p['key']) . '"' . ($isNew ? ' placeholder="z. B. 2-1"' : ' readonly') . '></div>';
    $body .= '<div class="col-sm-4"><label>Name</label><input class="form-control" name="' . $n . '[label]" value="' . rex_escape($p['label']) . '"></div>';
    $body .= '<div class="col-sm-2"><label>Spalten</label><select class="form-control" name="' . $n . '[columns]">';
    for ($c = 1; $c <= 4; ++$c) {
        $body .= '<option' . ($c === $p['columns'] ? ' selected' : '') . '>' . $c . '</option>';
    }
    $body .= '</select></div>';
    $body .= '<div class="col-sm-3"><label>Breiten (Vorschau)</label><input class="form-control" name="' . $n . '[widths]" value="' . rex_escape(implode(' ', $p['widths'])) . '" placeholder="2 1"></div>';
    $body .= '</div>';
    $body .= '<label>HTML auf der Website</label><textarea class="form-control rex-code" rows="6" name="' . $n . '[markup]">' . rex_escape($p['markup']) . '</textarea>';
    if (!$isNew && 0 === $used) {
        $body .= '<div class="checkbox"><label><input type="checkbox" name="' . $n . '[delete]" value="1"> Raster löschen</label></div>';
    }
    $body .= '</fieldset><hr>';
}

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', 'Raster', false);
$fragment->setVar('body', $body, false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit">' . rex_i18n::msg('form_save') . '</button>', false);

echo '<form method="post">' . rex_csrf_token::factory('fluid_columns_presets')->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';
