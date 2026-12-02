<?php
/*---------------------------------------------\
|											   |
| @Author:       Andrey Brykin (Drunya)        |
| @Version:      1.1                           |
| @Project:      CMS                           |
| @Package       AtomX CMS                     |
| @subpackege    AtmApiService class           |
| @copyright     ©Andrey Brykin 2010-2014      |
| @last mod.     2014/12/08                    |
|----------------------------------------------|
|											   |
| any partial or not partial extension         |
| CMS AtomX,without the consent of the         |
| author, is illegal                           |
|----------------------------------------------|
| Любое распространение                        |
| CMS AtomX или ее частей,                     |
| без согласия автора, является не законным    |
\---------------------------------------------*/



/**
 * @version       1.1.0
 * @author        Andrey Brykin
 * @url           http://atomx.net
 */
#[\AllowDynamicProperties]
class AtmApiService {

    private static $apiUrl = 'http://home.atomx.net/';
	

	public static function getLastVersion()
    {
		include_once __DIR__ . '/cms_updates.lib.php';
		$status = atm_cms_updates_cached_status();
		return !empty($status['update_available']) && !empty($status['remote_version'])
			? $status['remote_version'] : '';
	}

	
    public static function getServerMessage()
    {
        if (!Config::read('allow_server_notifications'))
            return '';

        $context  = stream_context_create(array('http' => array('method'  => 'GET', 'timeout' => 2)));
        $message = @file_get_contents(self::$apiUrl . 'cdn/message.php?v=' . FPS_VERSION, false, $context);
        return (!empty($message))
            ? json_decode($message, true) : array();
    }
}

