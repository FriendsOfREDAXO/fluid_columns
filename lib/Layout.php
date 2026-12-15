<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex;
use rex_article_content_base;
use rex_article_content_editor;
use rex_extension_point;

/**
 * Ausgabe des Moduls „Spalten“: sammelt die Blöcke seiner Spalten und setzt sie in das Raster.
 *
 *     Modulausgabe: <?php echo \FriendsOfRedaxo\FluidColumns\Layout::output($this); ?>
 */
final class Layout
{
    /** > 0, solange Spaltenblöcke für ein Layout gerendert werden (dann zeigt SLICE_SHOW sie an) */
    public static int $depth = 0;

    /** true, sobald auf der Seite ein Raster mit den Klassen fc-grid ausgegeben wurde (dann wird das CSS geladen) */
    public static bool $rendered = false;

    public static function output(rex_article_content_base $article): string
    {
        $slice = $article->getCurrentSlice();
        $articleId = $slice->getArticleId();
        $clang = $slice->getClangId();
        $revision = (int) $slice->getRevision();
        $sliceId = $slice->getId();

        $preset = self::preset((string) $slice->getValue(1));

        if ($article instanceof rex_article_content_editor) {
            return Backend::layoutPreview($articleId, $clang, $revision, $sliceId, $preset, $article);
        }

        $columns = [];
        foreach (Columns::children($articleId, $clang, $revision, $sliceId) as $child) {
            if (1 !== $child['status']) {
                continue;
            }
            $context = Context::forLayout($articleId, $clang, $revision, $sliceId, $child['col']);
            if ($context) {
                Context::push($context);
            }
            try {
                $columns[$child['col']] = ($columns[$child['col']] ?? '') . self::renderSlice($articleId, $clang, $revision, $child['id']);
            } finally {
                if ($context) {
                    Context::pop();
                }
            }
        }

        if (str_contains($preset['markup'], 'fc-grid')) {
            self::$rendered = true;
        }

        $entry = Columns::entry($articleId, $clang, $revision, $sliceId);

        return Presets::render($preset, $columns, (string) ($entry['widths'] ?? ''));
    }

    /** Raster zum Schlüssel; unbekannt → erstes Raster bzw. eine Spalte */
    public static function preset(string $key): array
    {
        $preset = Presets::get($key);
        if ($preset) {
            return $preset;
        }
        $all = Presets::all();
        if ($all) {
            return reset($all);
        }

        return Presets::normalize(['key' => 'fallback', 'label' => '1 Spalte', 'columns' => 1, 'markup' => '<div>{{col1}}</div>']);
    }

    /** Ein Spaltenblock genau so, wie REDAXO ihn auf der Seite ausgibt (Modulausgabe, REX_-Variablen, Links) */
    public static function renderSlice(int $articleId, int $clang, int $revision, int $sliceId): string
    {
        ++self::$depth;
        try {
            $content = new SliceRenderer($articleId, $clang);
            $content->setSliceRevision($revision);

            return $content->render($sliceId);
        } finally {
            --self::$depth;
        }
    }

    /**
     * EP SLICE_SHOW: Spaltenblöcke erscheinen nicht noch einmal oben auf der Seite – das Layout gibt sie aus.
     * Im Backend (Inhalte bearbeiten) bekommen sie eine Markierung ihrer Spalte.
     */
    public static function sliceShow(rex_extension_point $ep): ?string
    {
        if (self::$depth > 0) {
            return null;
        }
        $sliceId = (int) $ep->getParam('slice_id');
        $articleId = (int) $ep->getParam('article_id');
        $clang = (int) $ep->getParam('clang');
        $sql = $ep->getParam('sql');
        $revision = $sql instanceof \rex_sql ? (int) $sql->getValue(rex::getTablePrefix() . 'article_slice.revision') : 0;

        $entry = Columns::entry($articleId, $clang, $revision, $sliceId);
        if (!$entry) {
            return null;
        }

        if (Backend::isEditPage()) {
            return Backend::markSlice((string) $ep->getSubject(), $entry, $articleId, $clang, $revision);
        }

        return $entry['parent'] > 0 ? '' : null;
    }
}
