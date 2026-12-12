<?php

$root = dirname(__DIR__);
$module = (string)file_get_contents($root . '/sys/inc/module.class.php');

if (substr_count($module, '$this->getPageConfigValue(') !== 3) {
    throw new RuntimeException('Page settings must use one module-to-global fallback helper.');
}

if (strpos($module, "protected function getPageConfigValue(\$moduleKey, \$globalKey)") === false) {
    throw new RuntimeException('The page configuration fallback helper is missing.');
}

if (strpos($module, 'return h($value);') === false) {
    throw new RuntimeException('Page configuration values must remain HTML escaped.');
}

echo "Module page configuration refactor checks passed (3 assertions).\n";
