<?php
$root = dirname(__DIR__);
require $root . '/sys/inc/validate.class.php';

function users_phone_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
users_phone_check((bool)preg_match(V_PHONE, '+7 (999) 123-45-67'), 'International number with plus was rejected');
users_phone_check((bool)preg_match(V_PHONE, '+375 29 123-45-67'), 'Belarusian international number was rejected');
users_phone_check((bool)preg_match(V_PHONE, '+380 (67) 123-45-67'), 'Ukrainian international number was rejected');
users_phone_check((bool)preg_match(V_PHONE, '375291234567'), 'Digits-only phone was rejected');
users_phone_check(!preg_match(V_PHONE, '+7 abc 123'), 'Letters were accepted in a phone');
users_phone_check(!preg_match(V_PHONE, '+123'), 'Too short phone was accepted');

$source = (string)file_get_contents($root . '/modules/users/index.php');
users_phone_check(substr_count($source, "'pattern' => V_PHONE") === 3, 'User forms do not share the phone rule');
users_phone_check(substr_count($source, 'self::normalizeTelephone($telephone)') === 3, 'User forms do not preserve international phone formatting');
echo "User phone validation checks passed (8 assertions).\n";
