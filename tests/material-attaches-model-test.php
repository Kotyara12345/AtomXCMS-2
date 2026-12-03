<?php

$root = dirname(__DIR__);
$base = (string)file_get_contents($root . '/sys/inc/ORM/Models/MaterialAttaches.php');
$news = (string)file_get_contents($root . '/sys/inc/ORM/Models/NewsAttaches.php');
$stat = (string)file_get_contents($root . '/sys/inc/ORM/Models/StatAttaches.php');

function material_attaches_model_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

material_attaches_model_check(strpos($base, 'function getByEntity') !== false, 'Shared attachment lookup is missing.');
material_attaches_model_check(strpos($base, 'function getUserOveralFilesSize') !== false, 'Shared attachment size query is missing.');
material_attaches_model_check(strpos($news, 'extends MaterialAttachesModel') !== false && strpos($news, "'news_attaches'") !== false, 'News attachments must retain their table.');
material_attaches_model_check(strpos($stat, 'extends MaterialAttachesModel') !== false && strpos($stat, "'stat_attaches'") !== false, 'Article attachments must retain their table.');

echo "Material attachment model checks passed (4 assertions).\n";
