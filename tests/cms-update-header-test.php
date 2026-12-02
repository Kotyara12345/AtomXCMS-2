<?php
$root = dirname(__DIR__);
$api = (string)file_get_contents($root . '/sys/inc/AtmApiService.class.php');
$header = (string)file_get_contents($root . '/admin/template/header.php');
if (strpos($api, 'atm_cms_updates_cached_status') === false) throw new RuntimeException('Header update check can still use a network request');
if (strpos($header, 'href="updates.php"') === false) throw new RuntimeException('Admin update notice does not lead to the update page');
echo "CMS update header checks passed (2 assertions).\n";
