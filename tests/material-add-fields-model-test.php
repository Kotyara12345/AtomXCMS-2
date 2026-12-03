<?php
$root = dirname(__DIR__);
$base = (string)file_get_contents($root . '/sys/inc/ORM/Models/MaterialAddFields.php');
$news = (string)file_get_contents($root . '/sys/inc/ORM/Models/NewsAddFields.php');
$stat = (string)file_get_contents($root . '/sys/inc/ORM/Models/StatAddFields.php');
if (strpos($base, "'foreignKey' => 'field_id'") === false) throw new RuntimeException('Shared content relation is missing.');
if (strpos($news, "'news_add_fields'") === false || strpos($news, "'NewsAddContent'") === false) throw new RuntimeException('News custom-field model changed.');
if (strpos($stat, "'stat_add_fields'") === false || strpos($stat, "'StatAddContent'") === false) throw new RuntimeException('Article custom-field model changed.');
echo "Material add-field model checks passed (3 assertions).\n";
