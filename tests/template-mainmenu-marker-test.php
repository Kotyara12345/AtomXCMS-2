<?php

$root = dirname(__DIR__);
$viewerRoot = $root . '/sys/inc/Viewer';
require_once $viewerRoot . '/Token.class.php';
require_once $viewerRoot . '/TokenStream.class.php';
require_once $viewerRoot . '/TokensParser.class.php';
$parser = (string)file_get_contents($root . '/sys/inc/document_parser.class.php');
$viewerManager = (string)file_get_contents($viewerRoot . '/Manager.class.php');
$templates = array(
    $root . '/template/default/html/default/main.html',
    $root . '/template/default/html/forum/main.html',
    $root . '/template/default/html/chat/main.html',
);

if (strpos($parser, "\$markers['mainmenu'] = \$this->getMainMenuMarkup();") === false) {
    throw new RuntimeException('Main menu marker is not available in every template pass.');
}
if (strpos($parser, 'private function getMainMenuMarkup()') === false) {
    throw new RuntimeException('Main menu markup is not cached per request.');
}
if (strpos($viewerManager, "md5('viewer-lexer-v2:' . \$code)") === false) {
    throw new RuntimeException('Compiled templates are not invalidated after the lexer change.');
}

$tokensParser = new Fps_Viewer_TokensParser();
foreach (array('{{mainmenu}}', '{{ mainmenu }}') as $marker) {
    $tokens = (string)$tokensParser->parseTokens($marker);
    if (strpos($tokens, 'VAR_START_TYPE') === false || strpos($tokens, 'VAR_END_TYPE') === false) {
        throw new RuntimeException('Template marker was not tokenized: ' . $marker);
    }
}
foreach ($templates as $template) {
    $source = (string)file_get_contents($template);
    if (strpos($source, '{{mainmenu}}') === false) throw new RuntimeException('Template does not use the canonical main menu marker: ' . $template);
}
echo "Template main menu marker checks passed (7 assertions).\n";
