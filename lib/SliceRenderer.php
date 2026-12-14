<?php

namespace FriendsOfRedaxo\FluidColumns;

use rex_article_content_base;

/**
 * Gibt einen einzelnen Slice so aus, wie er im Artikel stünde: Modulausgabe mit REX_-Variablen, ohne Links aufzulösen
 * und ohne ART_CONTENT – beides geschieht wie bei allen anderen Blöcken einmal für die ganze Seite.
 *
 * @internal
 */
final class SliceRenderer extends rex_article_content_base
{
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
