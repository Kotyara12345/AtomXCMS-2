<?php
$root = dirname(__DIR__);
$news = (string)file_get_contents($root . '/sys/inc/ORM/Entities/News.php');
$stat = (string)file_get_contents($root . '/sys/inc/ORM/Entities/Stat.php');
function material_entity_save_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
foreach (array("'clean_url_title'", "'premoder'", "'rating'", "'on_home_top'") as $field) {
    material_entity_save_check(strpos($news, $field) !== false && strpos($stat, $field) !== false, 'Missing common save field ' . $field);
}
material_entity_save_check(strpos($news, "'news', \$params") !== false, 'News table save changed.');
material_entity_save_check(strpos($stat, "'stat', \$params") !== false, 'Article table save changed.');
echo "Material entity save contract checks passed (6 assertions).\n";
