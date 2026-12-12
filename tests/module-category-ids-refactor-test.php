<?php

$root = dirname(__DIR__);
$module = (string)file_get_contents($root . '/sys/inc/module.class.php');

if (substr_count($module, '$this->_normalizeCategoryIds(') !== 2) {
    throw new RuntimeException('Category id normalization must use one shared helper.');
}

if (strpos($module, 'protected function _normalizeCategoryIds($categoryIds)') === false) {
    throw new RuntimeException('The category id normalization helper is missing.');
}

if (strpos($module, '$ids[$categoryId] = $categoryId;') === false) {
    throw new RuntimeException('The category id helper must preserve only unique positive ids.');
}

echo "Module category ids refactor checks passed (3 assertions).\n";
