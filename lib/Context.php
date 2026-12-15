<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex;
use rex_article_content_base;
use rex_be_controller;

/**
 * Steht ein Block in einer Spalte? Für Module, die sich in Spalten anders verhalten sollen
 * (z. B. keine volle Breite, kein eigener Container, Einstellungen im Formular ausblenden).
 *
 *     Modulausgabe:  if (\FriendsOfRedaxo\FluidColumns\Context::inColumn($this)) { … }
 *     Moduleingabe:  if (\FriendsOfRedaxo\FluidColumns\Context::inColumn()) { … }
 *
 * In der Modulausgabe `$this` übergeben: Dann gilt es auf der Website, in der Vorschau und im Backend.
 * Ohne Argument gilt: auf der Website der Block, den das Spalten-Modul gerade ausgibt; im Backend
 * der Block, der gerade bearbeitet oder per „Block in Spalte … hinzufügen“ angelegt wird.
 *
 * @phpstan-type ColumnContext array{layout: int, column: int, columns: int, share: float}
 */
final class Context
{
    /** @var list<ColumnContext> */
    private static array $stack = [];

    /** true, wenn der Block in einer Spalte steht */
    public static function inColumn(?rex_article_content_base $article = null): bool
    {
        return null !== self::get($article);
    }

    /** Nummer der Spalte (1–4), 0 = nicht in einer Spalte */
    public static function column(?rex_article_content_base $article = null): int
    {
        return self::get($article)['column'] ?? 0;
    }

    /** Anzahl der Spalten des Rasters, 0 = nicht in einer Spalte */
    public static function columns(?rex_article_content_base $article = null): int
    {
        return self::get($article)['columns'] ?? 0;
    }

    /** Anteil der Spalte an der Breite (z. B. 0.5 bei 50 / 50), 1.0 = nicht in einer Spalte */
    public static function share(?rex_article_content_base $article = null): float
    {
        return self::get($article)['share'] ?? 1.0;
    }

    /** Spalten-Block (Slice-ID), in dem der Block steht, 0 = keiner */
    public static function layout(?rex_article_content_base $article = null): int
    {
        return self::get($article)['layout'] ?? 0;
    }

    /** @return ColumnContext|null */
    public static function get(?rex_article_content_base $article = null): ?array
    {
        if (null !== $article) {
            $slice = $article->getCurrentSlice();

            return self::forSlice($slice->getArticleId(), $slice->getClangId(), (int) $slice->getRevision(), $slice->getId());
        }
        if (self::$stack) {
            return self::$stack[array_key_last(self::$stack)];
        }
        if (!rex::isBackend() || 'content/edit' !== rex_be_controller::getCurrentPage()) {
            return null;
        }
        $articleId = rex_request('article_id', 'int', 0);
        $clang = rex_request('clang', 'int', 1);
        $function = rex_request('function', 'string', '');
        if ('add' === $function) {
            $col = rex_request('fc_col', 'int', 0);
            $layout = rex_request('fc_layout', 'int', 0);
            if ($col > 0 && $layout > 0) {
                return self::forLayout($articleId, $clang, Backend::revisionOf($layout), $layout, $col);
            }

            return null;
        }
        $sliceId = rex_request('slice_id', 'int', 0);
        if ('edit' === $function && $sliceId > 0) {
            return self::forSlice($articleId, $clang, Backend::revisionOf($sliceId), $sliceId);
        }

        return null;
    }

    /** @return ColumnContext|null */
    public static function forSlice(int $articleId, int $clang, int $revision, int $sliceId): ?array
    {
        $entry = Columns::entry($articleId, $clang, $revision, $sliceId);
        if (!$entry || $entry['parent'] <= 0) {
            return null;
        }

        return self::forLayout($articleId, $clang, $revision, $entry['parent'], $entry['col']);
    }

    /** @return ColumnContext|null */
    public static function forLayout(int $articleId, int $clang, int $revision, int $layoutId, int $col): ?array
    {
        $layout = Columns::entry($articleId, $clang, $revision, $layoutId);
        if (!$layout || !$layout['layout']) {
            return null;
        }
        $preset = Layout::preset((string) $layout['preset']);
        $widths = Presets::adjustable($preset) ? Presets::units($preset, (string) $layout['widths']) : $preset['widths'];
        $col = max(1, min($preset['columns'], $col));
        $sum = array_sum($widths);

        return [
            'layout' => $layoutId,
            'column' => $col,
            'columns' => (int) $preset['columns'],
            'share' => $sum > 0 ? round(($widths[$col - 1] ?? 1) / $sum, 4) : 1.0,
        ];
    }

    /**
     * @internal Layout::output setzt den Kontext, während es die Blöcke einer Spalte ausgibt
     * @param ColumnContext $context
     */
    public static function push(array $context): void
    {
        self::$stack[] = $context;
    }

    /** @internal */
    public static function pop(): void
    {
        array_pop(self::$stack);
    }
}
