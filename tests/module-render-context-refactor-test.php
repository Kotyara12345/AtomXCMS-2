<?php

$root = dirname(__DIR__);
$module = (string)file_get_contents($root . '/sys/inc/module.class.php');

if (substr_count($module, '$this->prepareTemplateMarkers($markers)') !== 2) {
    throw new RuntimeException('Both rendering paths must prepare template markers through one helper.');
}

if (strpos($module, 'protected function prepareTemplateMarkers(array $markers = array())') === false) {
    throw new RuntimeException('The shared template context helper is missing.');
}

if (strpos($module, '$this->_globalize($this->getGlobalMarkers());') === false) {
    throw new RuntimeException('The shared template context helper must globalize current markers.');
}

echo "Module render context refactor checks passed (3 assertions).\n";
