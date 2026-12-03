<?php

$source = (string)file_get_contents(dirname(__DIR__) . '/admin/materials_list.php');

function materials_category_selection_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

materials_category_selection_check(substr_count($source, '$this->selectedCategoryIds(') === 3,
    'Forms and category binding must share category selection normalization.');
materials_category_selection_check(substr_count($source, 'function selectedCategoryIds') === 1,
    'Category selection helper is missing or duplicated.');
materials_category_selection_check(strpos($source, '$selected[$categoryId] = $categoryId;') !== false,
    'Category selection must retain unique positive identifiers.');
materials_category_selection_check(substr_count($source, '$this->clearModuleCache($module, $Register);') === 2,
    'Add and edit forms must share module cache invalidation.');
materials_category_selection_check(substr_count($source, 'function clearModuleCache') === 1,
    'Module cache invalidation helper is missing or duplicated.');
materials_category_selection_check(substr_count($source, 'function buildCategoryOptionsBranch') === 1,
    'Category option branch renderer is missing or duplicated.');
materials_category_selection_check(strpos($source, 'array_fill_keys(array_map(\'intval\', (array)$selected), true)') !== false,
    'Selected category ids must be normalized before recursive rendering.');

echo "Materials category selection checks passed (7 assertions).\n";
