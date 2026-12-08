<?php

$source = file_get_contents(__DIR__ . '/../modules/shop/index.php');
$assertions = 0;

function shop_post_check($condition, $message)
{
    global $assertions;
    $assertions++;
    if (!$condition) throw new RuntimeException($message);
}

shop_post_check(strpos($source, 'private function requirePostRequest($fallback)') !== false, 'Shop has no shared POST request guard.');
shop_post_check(strpos($source, "strtoupper(\$_SERVER['REQUEST_METHOD']) !== 'POST'") !== false, 'Shop POST request guard does not validate HTTP method.');
shop_post_check(substr_count($source, '$this->requirePostRequest(') === 6, 'Shop cart actions do not consistently use the shared POST request guard.');
shop_post_check(strpos($source, 'private function promoReturnTarget()') !== false, 'Shop has no shared promo return target resolver.');
shop_post_check(substr_count($source, '$this->promoReturnTarget()') === 2, 'Shop promo actions do not consistently use the shared return target resolver.');

echo "Shop POST request checks passed ({$assertions} assertions).\n";
