<?php
/** CMS update checks and safe file deployment from the official repository. */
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
if (!function_exists('atm_cms_updates_fetch_json')) {
	function atm_cms_updates_fetch_json($url)
	{
		$data = json_decode((string)atm_cms_updates_fetch($url), true);
		return is_array($data) ? $data : array();
	}
}
if (!function_exists('atm_cms_updates_archive_url')) {
	function atm_cms_updates_archive_url()
	{
		return 'https://github.com/' . atm_cms_updates_repository() . '/archive/refs/heads/master.zip';
	}
}
if (!function_exists('atm_cms_updates_release')) {
	function atm_cms_updates_release()
	{
		$release = atm_cms_updates_fetch_json('https://api.github.com/repos/' . atm_cms_updates_repository() . '/releases/latest');
		if (empty($release['tag_name'])) return array();
		return array(
			'tag' => (string)$release['tag_name'],
			'name' => !empty($release['name']) ? (string)$release['name'] : (string)$release['tag_name'],
			'notes' => !empty($release['body']) ? (string)$release['body'] : '',
			'url' => !empty($release['html_url']) ? (string)$release['html_url'] : '',
			'published_at' => !empty($release['published_at']) ? (string)$release['published_at'] : ''
		);
	}
}
if (!function_exists('atm_cms_updates_recent_changes')) {
	function atm_cms_updates_recent_changes()
	{
		$commits = atm_cms_updates_fetch_json('https://api.github.com/repos/' . atm_cms_updates_repository() . '/commits?sha=master&per_page=12');
		if (!is_array($commits) || isset($commits['message'])) return array();
		$changes = array();
		foreach ($commits as $commit) {
			if (!is_array($commit) || empty($commit['commit']['message'])) continue;
			$changes[] = array(
				'sha' => !empty($commit['sha']) ? substr((string)$commit['sha'], 0, 12) : '',
				'message' => trim(strtok((string)$commit['commit']['message'], "\n")),
				'url' => !empty($commit['html_url']) ? (string)$commit['html_url'] : ''
			);
		}
		return $changes;
	}
}
if (!function_exists('atm_cms_updates_work_dir')) {
	function atm_cms_updates_work_dir()
	{
		return ROOT . DS . 'sys' . DS . 'tmp' . DS . 'cms_updates';
	}
}
if (!function_exists('atm_cms_updates_protected_path')) {
	function atm_cms_updates_protected_path($path)
	{
		$path = ltrim(str_replace('\\', '/', (string)$path), '/');
		$lower = strtolower($path);
		foreach (array('sys/settings/', 'sys/tmp/', 'sys/cache/', 'sys/logs/', 'sys/files/', 'sys/avatars/', 'install/', '.git/') as $prefix) {
			if (strpos($lower, $prefix) === 0) return true;
		}
		if ($lower === '.htaccess' || preg_match('#^sys/plugins/[^/]+/(?:config\.dat|credentials\.php)$#', $lower)) return true;
		return false;
	}
}
if (!function_exists('atm_cms_updates_safe_path')) {
	function atm_cms_updates_safe_path($path)
	{
		$path = str_replace('\\', '/', (string)$path);
		if ($path === '' || strpos($path, "\0") !== false || $path[0] === '/' || preg_match('#(^|/)\.\.?(?:/|$)#', $path)) return false;
		return (bool)preg_match('#^[A-Za-z0-9._@+() -]+(?:/[A-Za-z0-9._@+() -]+)*$#', $path);
	}
}
if (!function_exists('atm_cms_updates_download')) {
	function atm_cms_updates_download($url, $target)
	{
		$input = @fopen($url, 'rb');
		$output = @fopen($target, 'wb');
		if (!$input || !$output) { if ($input) fclose($input); if ($output) fclose($output); return false; }
		$size = 0; $limit = 100 * 1024 * 1024;
		while (!feof($input) && ($chunk = fread($input, 8192)) !== false) {
			$size += strlen($chunk);
			if ($size > $limit || fwrite($output, $chunk) !== strlen($chunk)) { fclose($input); fclose($output); @unlink($target); return false; }
		}
		fclose($input); fclose($output);
		return $size > 0;
	}
}
if (!function_exists('atm_cms_updates_archive_entries')) {
	function atm_cms_updates_archive_entries($archive)
	{
		if (!class_exists('ZipArchive')) return array('ok' => false, 'error' => 'На сервере не установлено расширение PHP ZipArchive.');
		$zip = new ZipArchive();
		if ($zip->open($archive) !== true) return array('ok' => false, 'error' => 'Не удалось открыть архив обновления.');
		$entries = array(); $prefix = '';
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$name = str_replace('\\', '/', (string)$zip->getNameIndex($i));
			if ($name === '' || substr($name, -1) === '/') continue;
			$parts = explode('/', $name, 2);
			if (count($parts) !== 2 || !atm_cms_updates_safe_path($name)) { $zip->close(); return array('ok' => false, 'error' => 'Архив содержит небезопасный путь.'); }
			if ($prefix === '') $prefix = $parts[0];
			if ($parts[0] !== $prefix) { $zip->close(); return array('ok' => false, 'error' => 'Архив имеет неверную структуру.'); }
			if (!atm_cms_updates_protected_path($parts[1])) $entries[] = array('name' => $name, 'path' => $parts[1]);
		}
		$zip->close();
		return empty($entries) ? array('ok' => false, 'error' => 'В архиве нет файлов для обновления.') : array('ok' => true, 'entries' => $entries);
	}
}
if (!function_exists('atm_cms_updates_remove_dir')) {
	function atm_cms_updates_remove_dir($dir)
	{
		if (!is_dir($dir)) return;
		$items = scandir($dir);
		foreach ($items as $item) {
			if ($item === '.' || $item === '..') continue;
			$path = $dir . DS . $item;
			if (is_dir($path)) atm_cms_updates_remove_dir($path); else @unlink($path);
		}
		@rmdir($dir);
	}
}
if (!function_exists('atm_cms_updates_release_lock')) {
	/** Release an update lock after either a successful or failed deployment. */
	function atm_cms_updates_release_lock($lock)
	{
		if (!is_resource($lock)) return;
		@flock($lock, LOCK_UN);
		@fclose($lock);
	}
}
if (!function_exists('atm_cms_updates_rollback')) {
	function atm_cms_updates_rollback($changes)
	{
		foreach (array_reverse($changes) as $change) {
			if (!empty($change['existed'])) {
				@copy($change['backup'], $change['target']);
			} else {
				@unlink($change['target']);
			}
		}
	}
}
if (!function_exists('atm_cms_updates_validate_migration')) {
	function atm_cms_updates_validate_migration($sql)
	{
		$sql = preg_replace('#/\*.*?\*/#s', '', preg_replace('/^\s*(?:--[^\r\n]*|#[^\r\n]*)/m', '', (string)$sql));
		$sql = trim($sql);
		if ($sql === '' || substr_count(rtrim($sql, ';'), ';') > 0) return '';
		if (preg_match('/\b(?:DROP|TRUNCATE|DELETE|REPLACE|RENAME|LOAD\s+DATA|GRANT|REVOKE)\b/i', $sql)) return '';
		if (!preg_match('/^(?:CREATE\s+(?:TABLE|INDEX)|ALTER\s+TABLE|INSERT\s+INTO|UPDATE)\b/i', $sql)) return '';
		if (preg_match('/^ALTER\s+TABLE.*\bDROP\b/is', $sql)) return '';
		return rtrim($sql, ';');
	}
}
if (!function_exists('atm_cms_updates_run_migrations')) {
	function atm_cms_updates_run_migrations()
	{
		$directory = ROOT . DS . 'sys' . DS . 'migrations';
		$files = is_dir($directory) ? glob($directory . DS . '*.sql') : array();
		if (empty($files)) return array('ok' => true, 'count' => 0);
		sort($files, SORT_STRING);
		$db = FpsPDO::get(); $table = $db->getFullTableName('cms_migrations');
		$db->query('CREATE TABLE IF NOT EXISTS ' . $table . ' (id varchar(191) NOT NULL, checksum char(64) NOT NULL, applied_at int unsigned NOT NULL, PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
		$appliedRows = $db->query('SELECT id, checksum FROM ' . $table); $applied = array();
		foreach ($appliedRows as $row) $applied[$row['id']] = $row['checksum'];
		$count = 0;
		foreach ($files as $file) {
			$id = basename($file, '.sql');
			if (!preg_match('/^\d{8,14}_[a-z0-9_-]+$/', $id)) return array('ok' => false, 'error' => 'Неверное имя миграции: ' . basename($file));
			$source = (string)@file_get_contents($file); $checksum = hash('sha256', $source);
			if (isset($applied[$id])) {
				if (!hash_equals((string)$applied[$id], $checksum)) return array('ok' => false, 'error' => 'Уже выполненная миграция была изменена: ' . $id);
				continue;
			}
			$sql = atm_cms_updates_validate_migration($source);
			if ($sql === '') return array('ok' => false, 'error' => 'Небезопасная или многокомандная миграция: ' . $id);
			try {
				$db->query($sql);
				$db->query("INSERT INTO " . $table . " (id, checksum, applied_at) VALUES ('" . $db->escape($id) . "', '" . $checksum . "', " . time() . ")");
				$count++;
			} catch (Throwable $error) {
				return array('ok' => false, 'error' => 'Ошибка миграции ' . $id . ': ' . $error->getMessage());
			}
		}
		return array('ok' => true, 'count' => $count);
	}
}
if (!function_exists('atm_cms_updates_apply')) {
	function atm_cms_updates_apply()
	{
		$work = atm_cms_updates_work_dir();
		if (!is_dir($work) && !@mkdir($work, 0700, true)) return array('ok' => false, 'error' => 'Не удалось подготовить каталог обновления.');
		$lock = @fopen($work . DS . 'update.lock', 'c');
		if (!$lock || !@flock($lock, LOCK_EX | LOCK_NB)) return array('ok' => false, 'error' => 'Обновление уже выполняется.');
		$nonce = bin2hex(random_bytes(8)); $archive = $work . DS . $nonce . '.zip'; $backupRoot = $work . DS . 'backups' . DS . date('Ymd-His') . '-' . $nonce;
		try {
			if (!atm_cms_updates_download(atm_cms_updates_archive_url(), $archive)) throw new RuntimeException('Не удалось скачать архив обновления.');
			$plan = atm_cms_updates_archive_entries($archive);
			if (empty($plan['ok'])) throw new RuntimeException($plan['error']);
			$zip = new ZipArchive();
			if ($zip->open($archive) !== true) throw new RuntimeException('Не удалось открыть архив обновления.');
			$changes = array();
			foreach ($plan['entries'] as $entry) {
				$target = ROOT . DS . str_replace('/', DS, $entry['path']);
				$targetDir = dirname($target);
				if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) throw new RuntimeException('Не удалось создать каталог для обновления.');
				$existed = is_file($target); $backup = $backupRoot . DS . str_replace('/', DS, $entry['path']);
				if ($existed) {
					if (!is_dir(dirname($backup)) && !@mkdir(dirname($backup), 0700, true)) throw new RuntimeException('Не удалось создать резервную копию.');
					if (!@copy($target, $backup)) throw new RuntimeException('Не удалось сохранить резервную копию файла.');
				}
				$source = $zip->getStream($entry['name']); $temp = $target . '.update-' . $nonce;
				$output = $source ? @fopen($temp, 'wb') : false;
				if (!$source || !$output) { if ($source) fclose($source); if ($output) fclose($output); throw new RuntimeException('Не удалось извлечь файл обновления.'); }
				while (!feof($source) && ($chunk = fread($source, 8192)) !== false) if (fwrite($output, $chunk) !== strlen($chunk)) { fclose($source); fclose($output); @unlink($temp); throw new RuntimeException('Не удалось записать файл обновления.'); }
				fclose($source); fclose($output);
				$changes[] = array('target' => $target, 'backup' => $backup, 'existed' => $existed);
				if (!@rename($temp, $target)) { @unlink($temp); throw new RuntimeException('Не удалось заменить файл обновления.'); }
			}
			$zip->close();
			$migrations = atm_cms_updates_run_migrations();
			if (empty($migrations['ok'])) throw new RuntimeException($migrations['error']);
			@unlink($archive); atm_cms_updates_release_lock($lock);
			return array('ok' => true, 'files' => count($changes), 'migrations' => (int)$migrations['count'], 'backup' => $backupRoot);
		} catch (Throwable $error) {
			if (isset($changes)) atm_cms_updates_rollback($changes);
			if (isset($zip) && $zip instanceof ZipArchive) $zip->close();
			@unlink($archive); atm_cms_updates_release_lock($lock);
			return array('ok' => false, 'error' => $error->getMessage());
		}
	}
}
if (!function_exists('atm_cms_updates_check')) {
	function atm_cms_updates_check($force = false)
	{
		$cached = atm_cms_updates_read_cache();
		if (!$force && !empty($cached['checked_at']) && (int)$cached['checked_at'] > time() - 21600) return $cached;
		$repo = atm_cms_updates_repository();
		$result = array('checked_at' => time(), 'current_version' => defined('FPS_VERSION') ? FPS_VERSION : '', 'remote_version' => '', 'commit' => '', 'commit_date' => '', 'commit_url' => 'https://github.com/' . $repo . '/commits/master', 'update_available' => false, 'release' => array(), 'changes' => array(), 'archive_url' => atm_cms_updates_archive_url(), 'error' => '');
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
		$result['release'] = atm_cms_updates_release();
		$result['changes'] = atm_cms_updates_recent_changes();
		atm_cms_updates_write_cache($result); return $result;
	}
}
