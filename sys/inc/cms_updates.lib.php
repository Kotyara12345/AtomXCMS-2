<?php
/** Safe CMS update checks. Remote code is never downloaded or executed. */
if (!function_exists('atm_cms_updates_repository')) {
	function atm_cms_updates_repository() { return 'Kotyara12345/AtomXCMS-2'; }
}
if (!function_exists('atm_cms_updates_normalize_version')) {
	function atm_cms_updates_normalize_version($version)
	{
		$version = trim((string)$version);
		if (!preg_match('/(\d+(?:\.\d+){0,2})(?:\s*[- ]?([a-z]+[a-z0-9.-]*))?/i', $version, $match)) return '';
		$numbers = explode('.', $match[1]);
		while (count($numbers) < 3) $numbers[] = '0';
		$result = implode('.', array_slice($numbers, 0, 3));
		return !empty($match[2]) ? $result . '-' . strtolower($match[2]) : $result;
	}
}
if (!function_exists('atm_cms_updates_is_newer')) {
	function atm_cms_updates_is_newer($remote, $current)
	{
		$remote = atm_cms_updates_normalize_version($remote);
		$current = atm_cms_updates_normalize_version($current);
		return $remote !== '' && $current !== '' && version_compare($remote, $current, '>');
	}
}
if (!function_exists('atm_cms_updates_extract_version')) {
	function atm_cms_updates_extract_version($source)
	{
		return preg_match("~define\s*\(\s*['\"]FPS_VERSION['\"]\s*,\s*['\"]([^'\"]+)~i", (string)$source, $match) ? trim($match[1]) : '';
	}
}
if (!function_exists('atm_cms_updates_cache_file')) {
	function atm_cms_updates_cache_file() { return ROOT . DS . 'sys' . DS . 'tmp' . DS . 'cms_updates.json'; }
}
if (!function_exists('atm_cms_updates_read_cache')) {
	function atm_cms_updates_read_cache()
	{
		$path = atm_cms_updates_cache_file();
		if (!is_file($path) || filesize($path) > 65536) return array();
		$data = json_decode((string)@file_get_contents($path), true);
		return is_array($data) ? $data : array();
	}
}
if (!function_exists('atm_cms_updates_cached_status')) {
	/**
	 * Return the last successful check without making a network request.
	 * This is used by the admin header so opening ordinary pages stays fast.
	 */
	function atm_cms_updates_cached_status()
	{
		$cached = atm_cms_updates_read_cache();
		return !empty($cached['remote_version']) ? $cached : array();
	}
}
if (!function_exists('atm_cms_updates_write_cache')) {
	function atm_cms_updates_write_cache($data)
	{
		$path = atm_cms_updates_cache_file(); $dir = dirname($path);
		if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return false;
		$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		if ($json === false) return false;
		$tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';
		if (@file_put_contents($tmp, $json, LOCK_EX) === false) return false;
		return @rename($tmp, $path);
	}
}
if (!function_exists('atm_cms_updates_fetch')) {
	function atm_cms_updates_fetch($url)
	{
		$context = stream_context_create(array('http' => array('method' => 'GET', 'timeout' => 8, 'ignore_errors' => false, 'follow_location' => 0, 'header' => "User-Agent: AtomXCMS-Update-Check/1.0\r\nAccept: application/vnd.github+json\r\n")));
		return @file_get_contents($url, false, $context);
	}
}
if (!function_exists('atm_cms_updates_check')) {
	function atm_cms_updates_check($force = false)
	{
		$cached = atm_cms_updates_read_cache();
		if (!$force && !empty($cached['checked_at']) && (int)$cached['checked_at'] > time() - 21600) return $cached;
		$repo = atm_cms_updates_repository();
		$result = array('checked_at' => time(), 'current_version' => defined('FPS_VERSION') ? FPS_VERSION : '', 'remote_version' => '', 'commit' => '', 'commit_date' => '', 'commit_url' => 'https://github.com/' . $repo . '/commits/master', 'update_available' => false, 'error' => '');
		$boot = atm_cms_updates_fetch('https://raw.githubusercontent.com/' . $repo . '/master/sys/boot.php');
		$result['remote_version'] = atm_cms_updates_extract_version($boot);
		if ($result['remote_version'] === '') {
			$result['error'] = 'Не удалось получить версию из репозитория GitHub.';
			atm_cms_updates_write_cache($result); return $result;
		}
		$commit = json_decode((string)atm_cms_updates_fetch('https://api.github.com/repos/' . $repo . '/commits/master'), true);
		if (is_array($commit)) {
			$result['commit'] = !empty($commit['sha']) ? substr((string)$commit['sha'], 0, 12) : '';
			$result['commit_date'] = !empty($commit['commit']['author']['date']) ? (string)$commit['commit']['author']['date'] : '';
			if (!empty($commit['html_url'])) $result['commit_url'] = (string)$commit['html_url'];
		}
		$result['update_available'] = atm_cms_updates_is_newer($result['remote_version'], $result['current_version']);
		atm_cms_updates_write_cache($result); return $result;
	}
}
