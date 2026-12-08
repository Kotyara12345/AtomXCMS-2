<?php

$root = dirname(__DIR__);
$plugin = $root . '/sys/plugins/yandex_metrica';
$config = json_decode((string) file_get_contents($plugin . '/config.dat'), true);
$index = (string) file_get_contents($plugin . '/index.php');
$lib = (string) file_get_contents($plugin . '/lib.php');
$settings = (string) file_get_contents($plugin . '/settings.php');
$assertions = 0;

function yandex_metrica_check($condition, $message)
{
    global $assertions;
    $assertions++;
    if (!$condition) throw new RuntimeException($message);
}

yandex_metrica_check(is_array($config) && $config['className'] === 'YandexMetricaPlugin', 'Plugin manifest is invalid.');
yandex_metrica_check(in_array('before_view', $config['points'], true), 'Plugin does not register a page-render hook.');
yandex_metrica_check(strpos($index, 'mc.yandex.ru/metrika/tag.js') !== false, 'Plugin does not inject the Metrica tag.');
yandex_metrica_check(strpos($lib, 'https://api-metrika.yandex.net/stat/v1/data') !== false, 'Plugin does not use the Metrica Reporting API.');
yandex_metrica_check(strpos($lib, "'ym:s:visits,ym:s:users,ym:s:pageviews,ym:s:bounceRate,ym:s:avgVisitDurationSeconds'") !== false, 'Plugin summary metrics are incomplete.');
yandex_metrica_check(strpos($lib, "credentials.php") !== false && strpos(file_get_contents($plugin . '/.gitignore'), 'credentials.php') !== false, 'OAuth token storage is not isolated from plugin configuration.');
yandex_metrica_check(strpos($settings, 'metrika:read') !== false && strpos($settings, 'Обновить данные') !== false, 'Admin settings do not expose Metrica setup and refresh.');
yandex_metrica_check(strpos($settings, 'https://oauth.yandex.ru/authorize?response_type=token') !== false, 'Admin settings do not explain how to obtain an OAuth token.');
yandex_metrica_check(strpos($settings, 'https://metrika.yandex.ru/list') !== false && strpos($settings, 'general/tag-id') !== false, 'Admin settings do not explain how to find a counter ID.');
yandex_metrica_check(strpos($settings, 'ym-metrics') !== false && strpos($settings, 'metricCards') !== false, 'Admin statistics are not rendered as metric cards.');
yandex_metrica_check(strpos($settings, '@media(max-width:760px)') !== false, 'Plugin settings are not responsive on narrow screens.');
yandex_metrica_check(strpos($lib, 'min(3650, $days ?: 7)') !== false, 'Plugin still limits report periods to 90 days.');
yandex_metrica_check(strpos($lib, "'dimensions' => 'ym:s:lastTrafficSource'") !== false, 'Plugin does not request traffic acquisition channels.');
yandex_metrica_check(strpos($settings, 'Каналы привлечения') !== false && strpos($settings, 'channelTable') !== false, 'Plugin does not display traffic acquisition channels.');
yandex_metrica_check(strpos($lib, 'validDateRange') !== false && strpos($lib, "'date1' => \$range['date1']") !== false, 'Plugin does not support a validated custom date range.');
yandex_metrica_check(strpos($settings, 'Точный диапазон') !== false && strpos($settings, 'date_from') !== false, 'Admin settings do not offer custom date fields.');
yandex_metrica_check(strpos($lib, 'ym:s:pageviews,ym:s:bounceRate,ym:s:avgVisitDurationSeconds') !== false, 'Channel metrics do not include bounces and average visit duration.');
yandex_metrica_check(strpos($settings, '<th>Отказы</th><th>Среднее время</th>') !== false, 'Channel table does not render bounces and average visit duration.');

echo "Yandex Metrica plugin checks passed ({$assertions} assertions).\n";
