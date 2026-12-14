<?php

$file = rex_addon::get('fluid_columns')->getPath('README.md');
[$toc, $content] = rex_markdown::factory()->parseWithToc((string) rex_file::get($file), 2, 3, [rex_markdown::SOFT_LINE_BREAKS => false]);

$fragment = new rex_fragment();
$fragment->setVar('content', $content, false);
$fragment->setVar('toc', $toc, false);
echo $fragment->parse('core/page/docs.php');
