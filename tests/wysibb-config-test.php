<?php
$root = dirname(__DIR__);
$editor_set = array();
require $root . '/sys/plugins/wysibb/config.php';
function wysibb_config_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
wysibb_config_check(count($editor_set) === 2, 'WysiBB must provide light and dark schemes');
wysibb_config_check($editor_set[0]['editor_body'] === $editor_set[1]['editor_body'], 'WysiBB schemes must share the editor body');
wysibb_config_check($editor_set[0]['editor_forum_quote'] === $editor_set[1]['editor_forum_quote'], 'WysiBB schemes must share quote handling');
wysibb_config_check($editor_set[0]['editor_forum_name'] === $editor_set[1]['editor_forum_name'], 'WysiBB schemes must share name insertion');
wysibb_config_check(strpos($editor_set[0]['editor_head'], 'wbbtheme.css') !== false, 'Light scheme CSS is missing');
wysibb_config_check(strpos($editor_set[1]['editor_head'], 'wbbtheme_dark.css') !== false, 'Dark scheme CSS is missing');
wysibb_config_check(strpos($editor_set[0]['editor_head'], 'fapos2.js?v={{ version }}') !== false, 'Preset cache version is missing');
echo "WysiBB config checks passed (7 assertions).\n";
