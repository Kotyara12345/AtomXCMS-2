<?php

function h($v)
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require_once dirname(__DIR__) . '/modules/shop/ShopCategoryTree.class.php';

function shop_category_tree_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$categories = array(
    array('id' => 1, 'parent_id' => 0, 'title' => 'Root', 'url' => '/r'),
    array('id' => 2, 'parent_id' => 1, 'title' => 'Child', 'url' => '/c'),
);
$tree = ShopCategoryTree::build($categories);
shop_category_tree_check(count($tree) === 1 && count($tree[0]['children']) === 1, 'Category tree nesting changed.');
shop_category_tree_check(strpos(ShopCategoryTree::html($tree, 2), 'class="active"') !== false, 'Active category is not highlighted.');
shop_category_tree_check(ShopCategoryTree::html(array()) === '', 'Empty category tree must not render markup.');
shop_category_tree_check(ShopCategoryTree::descendantIds(array(array('id' => 1, 'parent_id' => 0), array('id' => 2, 'parent_id' => 1), array('id' => 3, 'parent_id' => 2)), 1) === array(1, 2, 3), 'Descendant ids changed.');
shop_category_tree_check(ShopCategoryTree::descendantIds($categories, 0) === array(), 'Invalid category id must have no descendants.');
$crumbs = ShopCategoryTree::breadcrumbs($categories, 2);
shop_category_tree_check(count($crumbs) === 2 && (int)$crumbs[0]['id'] === 1, 'Category breadcrumbs changed.');
echo "Shop category tree checks passed (6 assertions).\n";
