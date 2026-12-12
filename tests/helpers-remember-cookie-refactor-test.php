<?php

$root = dirname(__DIR__);
$helpers = (string)file_get_contents($root . '/sys/inc/helpers.lib.php');

if (substr_count($helpers, 'function atm_remember_days()') !== 1) {
    throw new RuntimeException('Remember-me lifetime must have one shared implementation.');
}

if (substr_count($helpers, 'function atm_remember_cookie_options($expires)') !== 1) {
    throw new RuntimeException('Remember-me cookie options must have one shared implementation.');
}

if (substr_count($helpers, 'function atm_remember_set_cookie($name, $token, $expires)') !== 1
    || substr_count($helpers, 'function atm_remember_clear_cookie($name)') !== 1) {
    throw new RuntimeException('Remember-me cookie writes must have shared implementations.');
}

if (substr_count($helpers, 'function atm_ensure_remember_table($name)') !== 1
    || substr_count($helpers, "atm_ensure_remember_table('admin_remember');") !== 1
    || substr_count($helpers, "atm_ensure_remember_table('user_remember');") !== 1) {
    throw new RuntimeException('Remember-me table creation must use one shared implementation.');
}

if (substr_count($helpers, 'function atm_remember_token_is_valid($token)') !== 1
    || substr_count($helpers, 'atm_remember_token_is_valid($token)') !== 4) {
    throw new RuntimeException('Remember-me token validation must use one shared implementation.');
}

if (substr_count($helpers, 'function atm_remember_purge($tableName, $userId)') !== 1
    || substr_count($helpers, "atm_remember_purge('admin_remember', \$userId);") !== 1
    || substr_count($helpers, "atm_remember_purge('user_remember', \$userId);") !== 1) {
    throw new RuntimeException('Remember-me token revocation must use one shared implementation.');
}

if (substr_count($helpers, 'function atm_remember_forget($tableName, $cookieName)') !== 1
    || substr_count($helpers, "atm_remember_forget('admin_remember', 'atm_admin_remember');") !== 1
    || substr_count($helpers, "atm_remember_forget('user_remember', 'atm_user_remember');") !== 1) {
    throw new RuntimeException('Remember-me logout must use one shared implementation.');
}

require_once $root . '/sys/inc/helpers.lib.php';
if (!atm_remember_token_is_valid(str_repeat('a', 64))
    || atm_remember_token_is_valid(str_repeat('a', 63))
    || atm_remember_token_is_valid(str_repeat('g', 64))) {
    throw new RuntimeException('Remember-me token validator accepts an invalid token.');
}

if (substr_count($helpers, 'return atm_remember_days();') !== 2
    || substr_count($helpers, 'return atm_remember_cookie_options($expires);') !== 2
    || substr_count($helpers, "atm_remember_set_cookie('atm_") !== 2
    || substr_count($helpers, "atm_remember_clear_cookie('atm_") !== 2) {
    throw new RuntimeException('Public remember-me helpers must delegate to shared implementations.');
}

echo "Remember-me cookie refactor checks passed (9 assertions).\n";
