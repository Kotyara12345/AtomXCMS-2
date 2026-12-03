<?php

require_once dirname(__DIR__) . '/modules/shop/ShopReturnStatus.class.php';

function shop_return_status_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$statuses = ShopReturnStatus::all();
shop_return_status_check(count($statuses) === 4, 'All return states must be available.');
shop_return_status_check($statuses['received'] === 'Принят на склад', 'Received return label changed.');
shop_return_status_check(ShopReturnStatus::label('refunded') === 'Деньги возвращены', 'Refunded return label changed.');
shop_return_status_check(ShopReturnStatus::label('custom') === 'custom', 'Unknown return state must remain readable.');

echo "Shop return status checks passed (4 assertions).\n";
