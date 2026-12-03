<?php

require_once dirname(__DIR__) . '/modules/shop/ShopPaymentMethods.class.php';

function shop_payment_assert($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$methods = ShopPaymentMethods::all("card|Картой\ninvalid code|Bad\ncash");
shop_payment_assert(isset($methods['card']) && $methods['card']['title'] === 'Картой', 'Valid configured method missing.');
shop_payment_assert(isset($methods['cash']) && $methods['cash']['title'] === 'cash', 'Code must be fallback title.');
shop_payment_assert(!isset($methods['invalid code']), 'Invalid code must be ignored.');
shop_payment_assert(ShopPaymentMethods::all("card|Основная\ncard|Повтор")['card']['title'] === 'Повтор', 'Later method must override an earlier duplicate.');
$defaults = ShopPaymentMethods::all('');
shop_payment_assert(isset($defaults['cash']) && isset($defaults['transfer']), 'Default methods missing.');
echo "Shop payment methods checks passed (5 assertions).\n";
