<?php

use FriendsOfRedaxo\FluidColumns\Backend;
use FriendsOfRedaxo\FluidColumns\Bloecks;
use FriendsOfRedaxo\FluidColumns\Layout;
use FriendsOfRedaxo\FluidColumns\ModuleInput;
use FriendsOfRedaxo\FluidColumns\SliceRenderer;

/** @var rex_addon $this */

// Spaltenblöcke nicht doppelt ausgeben (Website) bzw. markieren (Backend)
rex_extension::register('SLICE_SHOW', Layout::sliceShow(...));

if (rex::isFrontend()) {
    // Vorschau aus der Historie: Spaltenblöcke einzeln laden (siehe SliceRenderer::limitQuery)
    rex_extension::register('ART_SLICES_QUERY', SliceRenderer::limitQuery(...), rex_extension::LATE);
    if ($this->getConfig('frontend_css', true)) {
        rex_extension::register('OUTPUT_FILTER', static function (rex_extension_point $ep) {
            if (!Layout::$rendered) {
                return null;
            }
            $link = '<link rel="stylesheet" href="' . rex_url::addonAssets('fluid_columns', 'fluid_columns.css') . '">';

            return str_replace('</head>', $link . "\n</head>", (string) $ep->getSubject());
        }, rex_extension::LATE);
    }

    return;
}

// bloecks: Layout und Blöcke beim Kopieren, Einfügen und Ziehen beisammen halten (auch für die bloecks-API)
if (rex::getUser() && rex_addon::get('bloecks')->isAvailable()) {
    Bloecks::register();
}

if (rex::getUser() && 'content' === rex_be_controller::getCurrentPagePart(1)) {
    Backend::rememberAddIntent();
    rex_extension::register('SLICE_MENU', Backend::sliceMenu(...));
    rex_extension::register('SLICE_ADDED', static function (rex_extension_point $ep) {
        Backend::sliceAdded($ep);

        return ModuleInput::saveWidths($ep);
    });
    rex_extension::register('SLICE_UPDATED', ModuleInput::saveWidths(...));
    rex_extension::register('SLICE_DELETED', Backend::heal(...));
    rex_extension::register('STRUCTURE_CONTENT_BEFORE_SLICES', Backend::heal(...), rex_extension::LATE);

    rex_view::addCssFile($this->getAssetsUrl('backend.css'));
    rex_view::addJsFile($this->getAssetsUrl('backend.js'));
}
