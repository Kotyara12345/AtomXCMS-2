<?php

require_once dirname(__DIR__) . '/modules/shop/ShopPromoCode.class.php';

function shop_promo_code_assert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

shop_promo_code_assert(ShopPromoCode::normalize(' sale-10 ') === 'SALE-10', 'Code must be trimmed and uppercased.');
shop_promo_code_assert(ShopPromoCode::normalize('x!') === '', 'Short unsafe code must be rejected.');
shop_promo_code_assert(ShopPromoCode::normalize('A!B@1') === 'AB1', 'Unsafe characters must be removed.');
shop_promo_code_assert(ShopPromoCode::normalize('A_') === 'A_', 'Two-character code must be accepted.');
shop_promo_code_assert(ShopPromoCode::normalize(str_repeat('A', 64)) === str_repeat('A', 64), '64-character code must be accepted.');
shop_promo_code_assert(ShopPromoCode::normalize(str_repeat('A', 65)) === '', 'Code longer than 64 characters must be rejected.');
shop_promo_code_assert(ShopPromoCode::idSet('1, 2 2 0 -3 wrong 04') === array(1 => 1, 2 => 2, 4 => 4), 'Promotion id set must keep unique positive numeric identifiers.');
shop_promo_code_assert(ShopPromoCode::idSet('') === array(), 'Empty promotion id set must be empty.');
echo "Shop promo code checks passed (8 assertions).\n";
