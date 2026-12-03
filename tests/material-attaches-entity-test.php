<?php

$root = dirname(__DIR__);
$base = (string)file_get_contents($root . '/sys/inc/ORM/Entities/MaterialAttaches.php');
$news = (string)file_get_contents($root . '/sys/inc/ORM/Entities/NewsAttaches.php');
$stat = (string)file_get_contents($root . '/sys/inc/ORM/Entities/StatAttaches.php');

function material_attaches_entity_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

material_attaches_entity_check(strpos($base, 'function save') !== false && strpos($base, 'function delete') !== false,
    'Shared attachment persistence is missing.');
material_attaches_entity_check(strpos($news, 'extends MaterialAttachesEntity') !== false
    && strpos($news, "return 'news_attaches'") !== false && strpos($news, "return 'news'") !== false,
    'News attachment entity must retain its table and directory.');
material_attaches_entity_check(strpos($stat, 'extends MaterialAttachesEntity') !== false
    && strpos($stat, "return 'stat_attaches'") !== false && strpos($stat, "return 'stat'") !== false,
    'Article attachment entity must retain its table and directory.');

echo "Material attachment entity checks passed (3 assertions).\n";
