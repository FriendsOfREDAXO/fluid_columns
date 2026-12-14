<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex;
use rex_article_content_base;
use rex_extension_point;
use rex_sql;

/**
 * Gibt einen einzelnen Slice so aus, wie er im Artikel stünde: Modulausgabe mit REX_-Variablen, ohne Links aufzulösen
 * und ohne ART_CONTENT – beides geschieht wie bei allen anderen Blöcken einmal für die ganze Seite.
 *
 * @internal
 */
final class SliceRenderer extends rex_article_content_base
{
    /**
     * EP ART_SLICES_QUERY (LATE): Vorschau eines Stands aus der Historie. Das History-Plugin ersetzt die Abfrage nur
     * für rex_article_content – ein einzelner Spaltenblock kommt hier deshalb selbst aus der History-Tabelle
     * (die IDs der Spaltenblöcke stammen in der Vorschau von dort, siehe Columns::map).
     */
    public static function limitQuery(rex_extension_point $ep): string
    {
        $query = (string) $ep->getSubject();
        $article = $ep->getParam('article');
        $date = Columns::historyDate();
        if (!$article instanceof self || 0 === (int) $article->getSlice || '' === $date || 0 !== (int) $article->slice_revision) {
            return $query;
        }
        $table = rex::getTablePrefix() . 'article_slice';
        if (str_contains($query, \rex_article_slice_history::getTable())) {
            return $query; // schon umgestellt
        }
        $query = (string) preg_replace('/\bFROM\s+' . preg_quote($table, '/') . '\b/', 'FROM ' . \rex_article_slice_history::getTable() . ' AS ' . $table, $query, 1);
        $date = rex_sql::factory()->escape($date);

        return (string) preg_replace('/\bORDER BY\b/i', 'AND ' . $table . '.history_date = ' . $date . ' ORDER BY', $query, 1);
    }

    public function render(int $sliceId): string
    {
        $oldEval = $this->eval;
        $this->setEval(true);
        $this->getSlice = $sliceId;
        try {
            return (string) $this->getArticle();
        } finally {
            $this->getSlice = 0;
            $this->setEval($oldEval);
        }
    }
}
