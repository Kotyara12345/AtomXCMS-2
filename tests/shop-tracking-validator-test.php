<?php
require_once dirname(__DIR__) . '/modules/shop/ShopTrackingValidator.class.php';

function shop_tracking_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

shop_tracking_check(ShopTrackingValidator::number(" AB\n12 ") === 'AB 12', 'Control characters must be replaced.');
shop_tracking_check(ShopTrackingValidator::number(str_repeat('A', 130)) === str_repeat('A', 128), 'Tracking number must be limited to 128 characters.');
shop_tracking_check(ShopTrackingValidator::url('') === true, 'Empty tracking URL must be allowed.');
shop_tracking_check(ShopTrackingValidator::url('https://example.test/a') === true, 'HTTPS tracking URL was rejected.');
shop_tracking_check(ShopTrackingValidator::url('http://example.test/a') === true, 'HTTP tracking URL was rejected.');
shop_tracking_check(ShopTrackingValidator::url('javascript:alert(1)') === false, 'Unsafe tracking URL was accepted.');
shop_tracking_check(ShopTrackingValidator::url('//example.test/a') === false, 'Protocol-relative tracking URL was accepted.');

echo "Shop tracking validator checks passed (7 assertions).\n";
