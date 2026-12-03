<?php

require_once dirname(__DIR__) . '/modules/shop/ShopCsvParser.class.php';

function shop_csv_assert($ok, $message)
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$map = ShopCsvParser::variantHeaderMap(array("\xEF\xBB\xBFid", 'Валюта', 'цена', 'цена'));
shop_csv_assert($map === array('variant_id' => 0, 'currency' => 1, 'price' => 2), 'Header aliases or first-match rule failed.');
shop_csv_assert(ShopCsvParser::headerMap(array(' SKU ', 'Количество'), array('sku' => array('sku'), 'stock' => array('количество'))) === array('sku' => 0, 'stock' => 1), 'Header map must normalize case and whitespace.');
shop_csv_assert(ShopCsvParser::flag('Да') === 1 && ShopCsvParser::flag('yes') === 1 && ShopCsvParser::flag('+') === 1, 'Truthy flags parsed incorrectly.');
shop_csv_assert(ShopCsvParser::flag('0') === 0 && ShopCsvParser::flag('no') === 0, 'Falsy flags parsed incorrectly.');
echo "Shop CSV parser checks passed (4 assertions).\n";
