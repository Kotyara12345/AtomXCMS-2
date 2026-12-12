<?php
define('ROOT', dirname(__DIR__)); define('DS', DIRECTORY_SEPARATOR); define('FPS_VERSION', '2.8 Beta');
require ROOT . '/sys/inc/cms_updates.lib.php';
function cms_updates_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
cms_updates_check(atm_cms_updates_normalize_version('2.8 Beta') === '2.8.0-beta', 'Beta version normalization failed');
cms_updates_check(atm_cms_updates_normalize_version('v2.8.1') === '2.8.1', 'Tag version normalization failed');
cms_updates_check(atm_cms_updates_is_newer('2.8.1', '2.8 Beta'), 'Newer version was not detected');
cms_updates_check(!atm_cms_updates_is_newer('2.8 Beta', '2.8.0'), 'Pre-release was marked as newer than stable');
cms_updates_check(atm_cms_updates_extract_version("<?php define('FPS_VERSION', '3.1');") === '3.1', 'Remote version was not extracted');
cms_updates_check(atm_cms_updates_extract_version('no version') === '', 'Invalid source produced a version');
cms_updates_check(strpos(atm_cms_updates_archive_url(), 'Kotyara12345/AtomXCMS-2/archive/refs/heads/master.zip') !== false, 'Update archive is not pinned to the official repository.');
cms_updates_check(atm_cms_updates_protected_path('sys/settings/config.dat'), 'CMS settings are not protected from updates.');
cms_updates_check(atm_cms_updates_protected_path('sys/plugins/yandex_metrica/credentials.php'), 'Plugin credentials are not protected from updates.');
cms_updates_check(!atm_cms_updates_protected_path('modules/news/index.php'), 'CMS code file was incorrectly excluded from updates.');
cms_updates_check(atm_cms_updates_safe_path('modules/news/index.php'), 'Safe update path was rejected.');
cms_updates_check(!atm_cms_updates_safe_path('../sys/boot.php'), 'Traversal path was accepted.');
cms_updates_check(atm_cms_updates_validate_migration('ALTER TABLE atomx_users ADD COLUMN locale varchar(10) NOT NULL') !== '', 'Safe migration was rejected.');
cms_updates_check(atm_cms_updates_validate_migration('DROP TABLE atomx_users') === '', 'Destructive migration was accepted.');
cms_updates_check(atm_cms_updates_validate_migration('ALTER TABLE atomx_users ADD a int; DELETE FROM atomx_users') === '', 'Multi-command migration was accepted.');
$lock = fopen('php://temp', 'c+');
atm_cms_updates_release_lock($lock);
cms_updates_check(!is_resource($lock), 'Update lock was not released.');
echo "CMS update checks passed (16 assertions).\n";
