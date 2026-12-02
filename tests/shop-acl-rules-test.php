<?php
$root = dirname(__DIR__);
$acl_rules = array();
require $root . '/sys/settings/acl_rules.php';

function shop_acl_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
shop_acl_check(isset($acl_rules['shop.view_catalog']['groups']) && in_array(0, $acl_rules['shop.view_catalog']['groups'], true), 'Guests cannot open the shop catalogue');
shop_acl_check(isset($acl_rules['shop.place_orders']['groups']) && in_array(0, $acl_rules['shop.place_orders']['groups'], true), 'Guests cannot place shop orders');
shop_acl_check($acl_rules['shop.manage_products']['groups'] === array(3, 4), 'Product management groups changed');
shop_acl_check($acl_rules['shop.manage_orders']['groups'] === array(3, 4), 'Order management groups changed');
shop_acl_check($acl_rules['shop.manage_settings']['groups'] === array(4), 'Shop settings must remain administrator-only');
echo "Shop ACL rule checks passed (5 assertions).\n";
