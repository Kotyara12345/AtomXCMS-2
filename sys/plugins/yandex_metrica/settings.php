<?php

require_once __DIR__ . '/lib.php';

#[\AllowDynamicProperties]
class YandexMetricaSettings
{
    public function edit()
    {
        if (empty($_SESSION['user']) || (int) $_SESSION['user']['status'] !== 4) {
            return '<div class="list"><div class="title">Яндекс Метрика</div><div class="level1"><ul class="error"><li>Недостаточно прав.</li></ul></div></div>';
        }

        $config = YandexMetricaService::config();
        $notice = '';
        $forceRefresh = false;
        if (!empty($_POST)) {
            if (!function_exists('atm_admin_csrf_check') || !atm_admin_csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
                $notice = $this->notice('error', 'Сессия истекла. Обновите страницу и повторите попытку.');
            } elseif (isset($_POST['save_yandex_metrica'])) {
                $counter = isset($_POST['counter_id']) ? trim((string) $_POST['counter_id']) : '';
                if ($counter !== '' && !preg_match('/^\d{1,20}$/', $counter)) {
                    $notice = $this->notice('error', 'Номер счётчика должен состоять только из цифр.');
                } else {
                    $dateFrom = isset($_POST['date_from']) ? trim((string) $_POST['date_from']) : '';
                    $dateTo = isset($_POST['date_to']) ? trim((string) $_POST['date_to']) : '';
                    if (($dateFrom !== '' || $dateTo !== '') && !YandexMetricaService::validDateRange($dateFrom, $dateTo)) {
                        $notice = $this->notice('error', 'Укажите обе даты в корректном порядке: начало периода не позже окончания.');
                    } else {
                        $config['counter_id'] = $counter;
                        $config['period_days'] = YandexMetricaService::periodDays(isset($_POST['period_days']) ? $_POST['period_days'] : 7);
                        $config['date_from'] = $dateFrom;
                        $config['date_to'] = $dateTo;
                        $token = isset($_POST['oauth_token']) ? trim((string) $_POST['oauth_token']) : '';
                        if (YandexMetricaService::saveConfig($config) && YandexMetricaService::saveToken($token)) {
                            if (function_exists('atm_admin_audit')) atm_admin_audit('yandex_metrica_saved', 'counter: ' . $counter);
                            $notice = $this->notice('success', 'Настройки сохранены.');
                        } else {
                            $notice = $this->notice('error', 'Не удалось сохранить настройки плагина.');
                        }
                    }
                }
            } elseif (isset($_POST['refresh_yandex_metrica'])) {
                $forceRefresh = true;
            }
        }

        $counterId = YandexMetricaService::counterId($config);
        $days = YandexMetricaService::periodDays(isset($config['period_days']) ? $config['period_days'] : 7);
        $dateFrom = isset($config['date_from']) ? (string) $config['date_from'] : '';
        $dateTo = isset($config['date_to']) ? (string) $config['date_to'] : '';
        $range = array('days' => $days, 'date_from' => $dateFrom, 'date_to' => $dateTo);
        $token = YandexMetricaService::token();
        $summary = ($counterId && $token !== '') ? YandexMetricaService::summary($counterId, $token, $range, $forceRefresh) : null;

        $guide = '<section class="ym-guide"><div class="ym-guide-icon">Я</div><div><h2>Подключение за 3 шага</h2><p>Номер счётчика: откройте <a href="https://metrika.yandex.ru/list" target="_blank" rel="noopener noreferrer">Мои счётчики</a>, найдите нужный сайт — номер указан рядом с его адресом. Также он есть в Настройки → Счётчик.</p><ol><li>Создайте приложение <a href="https://yandex.ru/dev/metrika/ru/intro/authorization" target="_blank" rel="noopener noreferrer">по инструкции Яндекса</a> и выберите доступ <code>metrika:read</code>.</li><li>Скопируйте ClientID и откройте <code>https://oauth.yandex.ru/authorize?response_type=token&amp;client_id=&lt;ClientID&gt;</code>.</li><li>Авторизуйтесь под аккаунтом с доступом к счётчику, скопируйте токен и вставьте его ниже.</li></ol><a class="ym-text-link" href="https://www.yandex.ru/support/metrica/ru/general/tag-id" target="_blank" rel="noopener noreferrer">Как найти номер счётчика ↗</a></div></section>';

        $output = $this->styles() . '<div class="ym-admin"><div class="ym-hero"><div><span class="ym-kicker">ANALYTICS</span><h1>Яндекс Метрика</h1><p>Подключите счётчик и следите за ключевыми показателями сайта прямо в панели управления.</p></div><span class="ym-status ' . ($counterId ? 'is-ready' : '') . '">' . ($counterId ? 'Счётчик указан' : 'Требуется настройка') . '</span></div>'
            . '<form method="post" action="' . h(get_url('/admin/plugins.php?ac=edit&dir=yandex_metrica')) . '"><div class="list ym-panel">'
            . '<div class="title">Настройки подключения</div><div class="level1">' . $notice
            . $guide
            . '<div class="setting-item ym-field"><div class="left"><strong>Номер счётчика</strong><span>Цифровой идентификатор Метрики</span></div><div class="right"><input name="counter_id" inputmode="numeric" value="' . h(isset($config['counter_id']) ? $config['counter_id'] : '') . '" placeholder="12345678" /></div><div class="clear"></div></div>'
            . '<div class="setting-item ym-field"><div class="left"><strong>OAuth-токен</strong><span>Требуется право metrika:read. После сохранения токен не показывается.</span></div><div class="right"><input name="oauth_token" type="password" autocomplete="new-password" placeholder="' . ($token !== '' ? 'Токен сохранён; оставьте пустым, чтобы не менять' : 'OAuth-токен') . '" /></div><div class="clear"></div></div>'
            . '<div class="setting-item ym-field"><div class="left"><strong>Период отчёта</strong><span>От 1 до 3650 дней (до 10 лет)</span></div><div class="right ym-period"><input name="period_days" type="number" min="1" max="3650" value="' . $days . '" /> <span>дней</span></div><div class="clear"></div></div>'
            . '<div class="setting-item ym-field"><div class="left"><strong>Точный диапазон</strong><span>Необязательно. Если заполнены обе даты, они заменяют период в днях.</span></div><div class="right ym-dates"><label>С <input name="date_from" type="date" value="' . h($dateFrom) . '" /></label><label>По <input name="date_to" type="date" value="' . h($dateTo) . '" /></label></div><div class="clear"></div></div>'
            . '<div class="setting-item ym-actions"><div class="left"></div><div class="right">' . (function_exists('atm_admin_csrf_input') ? atm_admin_csrf_input() : '') . '<input class="save-button" type="submit" name="save_yandex_metrica" value="Сохранить настройки" /></div><div class="clear"></div></div>'
            . '</div></div></form>';

        $output .= '<div class="list ym-panel ym-summary"><div class="title">Сводка Метрики</div><div class="level1">';
        if ($summary === null) {
            $output .= '<p>Укажите номер счётчика и OAuth-токен. Для чтения статистики токену требуется право <code>metrika:read</code>.</p>';
        } elseif (empty($summary['ok'])) {
            $output .= '<ul class="error"><li>' . h($summary['error']) . '</li></ul>';
        } else {
            $output .= '<div class="ym-summary-head"><p>Период: ' . h($summary['date1']) . ' — ' . h($summary['date2']) . '</p><span>' . ($summary['cached'] ? 'Данные из кэша' : 'Данные обновлены') . '</span></div>'
                . $this->metricCards($summary)
                . $this->channelTable(isset($summary['channels']) ? $summary['channels'] : array(), isset($summary['channels_error']) ? $summary['channels_error'] : '')
                . '<form method="post" action="' . h(get_url('/admin/plugins.php?ac=edit&dir=yandex_metrica')) . '">' . (function_exists('atm_admin_csrf_input') ? atm_admin_csrf_input() : '') . '<input class="save-button" type="submit" name="refresh_yandex_metrica" value="Обновить данные" /></form>';
        }
        return $output . '</div></div></div>';
    }

    private function duration($seconds)
    {
        $seconds = max(0, (int) $seconds);
        return sprintf('%02d:%02d', (int) floor($seconds / 60), $seconds % 60);
    }

    private function notice($type, $message)
    {
        return '<ul class="' . ($type === 'success' ? 'success' : 'error') . '"><li>' . h($message) . '</li></ul>';
    }

    private function metricCards($summary)
    {
        $metrics = array(
            array('Визиты', (int) $summary['visits']), array('Посетители', (int) $summary['users']),
            array('Просмотры', (int) $summary['pageviews']), array('Отказы', number_format((float) $summary['bounce_rate'], 2, ',', ' ') . '%'),
            array('Среднее время', $this->duration($summary['avg_visit_seconds'])),
        );
        $html = '<div class="ym-metrics">';
        foreach ($metrics as $metric) $html .= '<div class="ym-metric"><span>' . h($metric[0]) . '</span><strong>' . h($metric[1]) . '</strong></div>';
        return $html . '</div>';
    }

    private function channelTable($channels, $error)
    {
        $html = '<section class="ym-channels"><div class="ym-channels-head"><h2>Каналы привлечения</h2><span>Последний значимый источник</span></div>';
        if ($error !== '') return $html . '<p class="ym-channel-error">' . h($error) . '</p></section>';
        if (empty($channels)) return $html . '<p class="ym-channel-error">За выбранный период каналы привлечения не найдены.</p></section>';
        $html .= '<div class="ym-table-wrap"><table><thead><tr><th>Канал</th><th>Визиты</th><th>Посетители</th><th>Просмотры</th><th>Отказы</th><th>Среднее время</th></tr></thead><tbody>';
        foreach ($channels as $channel) {
            $html .= '<tr><td>' . h($channel['name']) . '</td><td>' . (int) $channel['visits'] . '</td><td>' . (int) $channel['users'] . '</td><td>' . (int) $channel['pageviews'] . '</td><td>' . number_format(isset($channel['bounce_rate']) ? (float) $channel['bounce_rate'] : 0, 2, ',', ' ') . '%</td><td>' . $this->duration(isset($channel['avg_visit_seconds']) ? $channel['avg_visit_seconds'] : 0) . '</td></tr>';
        }
        return $html . '</tbody></table></div></section>';
    }

    private function styles()
    {
        return '<style>.ym-admin{max-width:1080px;margin:0 auto;color:#172033}.ym-hero{margin:0 0 18px;padding:26px 30px;border-radius:16px;background:linear-gradient(120deg,#141b2d,#5035a4);color:#fff;display:flex;justify-content:space-between;gap:20px;align-items:flex-start}.ym-kicker{font-size:11px;letter-spacing:1.4px;opacity:.7}.ym-hero h1{margin:6px 0 8px;font-size:28px}.ym-hero p{margin:0;max-width:610px;color:#ddd6ff}.ym-status{padding:8px 11px;border-radius:999px;background:#ffffff1e;white-space:nowrap;font-size:12px}.ym-status.is-ready{background:#4ad295;color:#102419}.ym-panel{border-radius:14px;overflow:hidden;box-shadow:0 6px 18px #1f2b4a12}.ym-panel>.title{padding:16px 22px;background:#fff;font-size:17px;color:#172033}.ym-panel .level1{padding:0 22px 20px;background:#fff}.ym-guide{display:flex;gap:16px;margin:8px 0 20px;padding:18px;border:1px solid #dce3ff;border-radius:12px;background:#f6f8ff}.ym-guide-icon{width:34px;height:34px;flex:0 0 34px;border-radius:10px;background:#ffdb4d;color:#1e1e1e;text-align:center;line-height:34px;font-weight:800}.ym-guide h2{margin:0 0 7px;font-size:16px}.ym-guide p,.ym-guide ol{margin:7px 0;color:#536078;line-height:1.55}.ym-guide code{font-size:11px;word-break:break-all}.ym-text-link{font-weight:600}.ym-field{padding:16px 0!important;border-top:1px solid #eef1f7}.ym-field .left{color:#172033!important}.ym-field .left strong,.ym-field .left span{display:block}.ym-field .left span{margin-top:4px;font-size:12px;color:#75819a}.ym-field input{width:100%;max-width:440px;padding:10px 12px;border:1px solid #ccd4e5;border-radius:8px;box-sizing:border-box}.ym-period input{width:90px}.ym-actions{padding:18px 0 0!important}.ym-actions .save-button,.ym-summary .save-button{border:0!important;border-radius:8px!important;background:#5a78ff!important;color:#fff!important;padding:10px 16px!important;font-weight:600;box-shadow:none!important}.ym-summary{margin-top:18px}.ym-summary-head{display:flex;justify-content:space-between;align-items:center;margin:8px 0 16px;color:#66738d}.ym-summary-head p{margin:0}.ym-summary-head span{font-size:12px;padding:6px 9px;background:#edf9f3;color:#21865c;border-radius:999px}.ym-metrics{display:grid;grid-template-columns:repeat(5,1fr);gap:10px;margin-bottom:18px}.ym-metric{padding:15px;border:1px solid #e8ecf4;border-radius:10px;background:#fbfcff}.ym-metric span{display:block;font-size:12px;color:#75819a}.ym-metric strong{display:block;margin-top:7px;font-size:21px;color:#1d2b49}.ym-channels{margin:22px 0}.ym-channels-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}.ym-channels h2{margin:0;font-size:17px}.ym-channels-head span,.ym-channel-error{font-size:12px;color:#75819a}.ym-table-wrap{border:1px solid #e8ecf4;border-radius:10px;overflow:auto}.ym-channels table{width:100%;border-collapse:collapse}.ym-channels th,.ym-channels td{padding:11px 13px;text-align:left;border-bottom:1px solid #edf0f5}.ym-channels th{font-size:11px;letter-spacing:.4px;text-transform:uppercase;color:#75819a;background:#fbfcff}.ym-channels tr:last-child td{border-bottom:0}.ym-channels td:not(:first-child){font-weight:600}@media(max-width:760px){.ym-hero{padding:20px;display:block}.ym-status{display:inline-block;margin-top:16px}.ym-panel .level1{padding:0 15px 16px}.ym-guide{display:block}.ym-guide-icon{margin-bottom:12px}.ym-field .left,.ym-field .right{width:100%!important;float:none!important}.ym-field .right{margin-top:10px}.ym-metrics{grid-template-columns:repeat(2,1fr)}.ym-summary-head,.ym-channels-head{display:block}.ym-summary-head span{display:inline-block;margin-top:8px}}</style>';
    }
}

$obj = new YandexMetricaSettings();
$output = $obj->edit();
