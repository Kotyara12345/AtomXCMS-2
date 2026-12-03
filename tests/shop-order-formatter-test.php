<?php
require_once dirname(__DIR__) . '/modules/shop/ShopOrderFormatter.class.php';

function shop_order_formatter_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

shop_order_formatter_check(ShopOrderFormatter::date('0000-00-00 00:00:00') === '', 'Empty database date must stay empty.');
shop_order_formatter_check(ShopOrderFormatter::date('2026-12-03 08:05:00') === '03.12.2026 08:05', 'Order date format changed.');
shop_order_formatter_check(ShopOrderFormatter::date('not-a-date') === 'not-a-date', 'Invalid date must be preserved for diagnostics.');
shop_order_formatter_check(ShopOrderFormatter::number(42) === 100042, 'Public order number changed.');
shop_order_formatter_check(ShopOrderFormatter::number('7') === 100007, 'String order id must be supported.');

echo "Shop order formatter checks passed (5 assertions).\n";
echo "OK\n";
