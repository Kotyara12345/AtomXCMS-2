<?php

$root = dirname(__DIR__);
$statistics = (string)file_get_contents($root . '/modules/statistics/index.php');

if (substr_count($statistics, 'atm_read_online_counter()') !== 1) {
    throw new RuntimeException('Statistics must use the shared online counter reader.');
}

if (strpos($statistics, '$data = atm_read_serialized_array_file($path);') === false) {
    throw new RuntimeException('Statistics array reader must delegate to the shared serialized reader.');
}

if (substr_count($statistics, 'atm_write_serialized_array_file(') !== 3) {
    throw new RuntimeException('Statistics serialized writes must use the shared writer.');
}

if (strpos($statistics, 'public static function getWhoOnline()') === false) {
    throw new RuntimeException('The statistics compatibility adapter must remain a public static method.');
}

if (strpos($statistics, "return array('users' => \$online['users'], 'quests' => \$online['guests']);") === false) {
    throw new RuntimeException('The statistics compatibility adapter changed its public response shape.');
}

echo "Statistics online counter refactor checks passed (5 assertions).\n";
