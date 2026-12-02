<?php
$source = (string)file_get_contents(dirname(__DIR__) . '/admin/materials_list.php');
if (substr_count($source, '$this->editorAssets()') !== 2) throw new RuntimeException('Material forms do not share editor assets');
if (substr_count($source, 'function editorAssets') !== 1) throw new RuntimeException('Editor assets helper is missing');
if (substr_count($source, 'fapos2.js?v=') !== 1) throw new RuntimeException('Editor preset version is duplicated');
echo "Materials editor asset checks passed (3 assertions).\n";
