<?php

$root = dirname(__DIR__);
$helpers = (string)file_get_contents($root . '/sys/inc/helpers.lib.php');

if (substr_count($helpers, 'atm_registered_users_cache()') !== 3) {
    throw new RuntimeException('Registered users cache setup must use one shared helper.');
}

if (strpos($helpers, "\$cache->prefix = 'statistic';") === false || strpos($helpers, '$cache->lifeTime = 3600;') === false) {
    throw new RuntimeException('Registered users cache helper has incomplete configuration.');
}

echo "Registered users cache refactor checks passed (2 assertions).\n";
