<?php

require_once dirname(__DIR__) . '/modules/shop/ShopCartCalculator.class.php';

function shop_cart_assert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$summary = ShopCartCalculator::summarize(array(
    array('total' => '19.99', 'quantity' => '2'),
    array('total' => 5.01, 'quantity' => 1),
));
shop_cart_assert(abs($summary['subtotal'] - 25.0) < 0.00001, 'Cart subtotal must sum line totals.');
shop_cart_assert($summary['quantity'] === 3, 'Cart quantity must sum line quantities.');
shop_cart_assert(ShopCartCalculator::summarize(array()) === array('subtotal' => 0.0, 'quantity' => 0), 'Empty cart must have zero totals.');
shop_cart_assert(ShopCartCalculator::normalize(array('2' => '3', 0 => 5, 4 => 0, -1 => 2, 7 => -1)) === array(2 => 3), 'Cart normalization must retain only positive ids and quantities.');
shop_cart_assert(ShopCartCalculator::normalize('not-a-cart') === array(), 'Non-array cart payload must be empty.');

echo "Shop cart calculator checks passed (5 assertions).\n";
