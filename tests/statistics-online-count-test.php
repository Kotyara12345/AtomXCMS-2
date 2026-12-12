<?php

$source = file_get_contents(__DIR__ . '/../modules/statistics/index.php');
$assertions = 0;

function statistics_online_check($condition, $message)
{
    global $assertions;
    $assertions++;
    if (!$condition) throw new RuntimeException($message);
}

statistics_online_check(strpos($source, '$online = getWhoOnline();') !== false, 'Online statistics do not delegate to the shared counter reader.');
statistics_online_check(strpos($source, "return array('users' => \$online['users'], 'quests' => \$online['guests']);") !== false, 'Online statistics do not preserve the legacy guest-count key.');
statistics_online_check(substr_count($source, 'self::_readArrayFile(') === 5, 'Statistics file consumers do not share validated array loading.');
statistics_online_check(strpos($source, "return is_array(\$data) ? \$data : array();") !== false, 'Statistics file loader does not reject invalid serialized data.');

echo "Statistics online-count checks passed ({$assertions} assertions).\n";
