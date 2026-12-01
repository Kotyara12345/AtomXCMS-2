<?php
/**
 * Editorial permissions must remain configurable through the core ACL.
 *
 *     php tests/cms-editorial-acl-test.php
 */

$root = dirname(__DIR__);
$acl_rules = array();
require $root . '/sys/settings/acl_rules.php';

$required = array(
    'news.publish_materials',
    'news.manage_revisions',
    'news.schedule_materials',
    'news.manage_seo_templates',
);
$failures = array();
foreach ($required as $rule) {
    if (empty($acl_rules[$rule]['groups']) || !is_array($acl_rules[$rule]['groups'])) {
        $failures[] = $rule;
    }
}

if ($failures) {
    echo "FAIL\n- Missing ACL rules: " . implode(', ', $failures) . "\n";
    exit(1);
}

echo 'OK' . "\n" . count($required) . " assertions\n";
