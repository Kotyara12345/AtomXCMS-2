<?php
$root = dirname(__DIR__);
require $root . '/sys/inc/validate.class.php';
require $root . '/sys/inc/phone.lib.php';

function users_phone_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
users_phone_check((bool)preg_match(V_PHONE, '+7 (999) 123-45-67'), 'International number with plus was rejected');
users_phone_check((bool)preg_match(V_PHONE, '+375 29 123-45-67'), 'Belarusian international number was rejected');
users_phone_check((bool)preg_match(V_PHONE, '+380 (67) 123-45-67'), 'Ukrainian international number was rejected');
users_phone_check((bool)preg_match(V_PHONE, '375291234567'), 'Digits-only phone was rejected');
users_phone_check(!preg_match(V_PHONE, '+7 abc 123'), 'Letters were accepted in a phone');
users_phone_check(!preg_match(V_PHONE, '+123'), 'Too short phone was accepted');
users_phone_check(AtmPhone::normalize('+375 (29) 123-45-67') === '+375291234567', 'Belarusian number was not normalized');
users_phone_check(AtmPhone::normalize('380 (67) 123-45-67') === '380671234567', 'Digits-only international number was not normalized');
users_phone_check(AtmPhone::valid('+380 (67) 123-45-67'), 'Shared validator rejected a Ukrainian number');

$source = (string)file_get_contents($root . '/modules/users/index.php');
users_phone_check(substr_count($source, "'pattern' => V_PHONE") === 3, 'User forms do not share the phone rule');
users_phone_check(substr_count($source, 'AtmPhone::normalize($telephone)') === 3, 'User forms do not preserve international phone formatting');
users_phone_check(strpos($source, 'normalizeTelephone') === false, 'Users module still contains a duplicate phone normalizer');
echo "User phone validation checks passed (12 assertions).\n";
