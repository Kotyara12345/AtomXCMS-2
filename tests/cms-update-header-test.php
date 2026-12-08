<?php
$root = dirname(__DIR__);
$api = (string)file_get_contents($root . '/sys/inc/AtmApiService.class.php');
$header = (string)file_get_contents($root . '/admin/template/header.php');
$updates = (string)file_get_contents($root . '/admin/updates.php');
if (strpos($api, 'atm_cms_updates_cached_status') === false) throw new RuntimeException('Header update check can still use a network request');
if (strpos($header, 'href="updates.php"') === false) throw new RuntimeException('Admin update notice does not lead to the update page');
if (strpos($updates, 'confirm_backup') === false || strpos($updates, 'Обновить CMS') === false) throw new RuntimeException('CMS update page has no guarded update action');
if (strpos($updates, 'Последние изменения кода') === false || strpos($updates, 'Миграции базы данных') === false) throw new RuntimeException('CMS update page does not show changes and database migration warning');
echo "CMS update header checks passed (4 assertions).\n";
