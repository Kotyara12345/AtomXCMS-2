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
echo "CMS update checks passed (6 assertions).\n";
