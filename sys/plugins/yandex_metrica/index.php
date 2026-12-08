<?php

require_once __DIR__ . '/lib.php';

#[\AllowDynamicProperties]
class YandexMetricaPlugin
{
    public function __construct($params)
    {
    }

    public function common($params, $point)
    {
        if ($point !== 'before_view' || !is_string($params) || stripos($params, '</head>') === false) {
            return $params;
        }

        $config = YandexMetricaService::config();
        $counterId = YandexMetricaService::counterId($config);
        if ($counterId === 0 || strpos($params, 'mc.yandex.ru/metrika/tag.js') !== false) {
            return $params;
        }

        return preg_replace('#</head>#i', YandexMetricaService::tag($counterId) . "\n</head>", $params, 1);
    }
}
