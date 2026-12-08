<?php
include_once '../sys/boot.php';
include_once ROOT . '/admin/inc/adm_boot.php';
include_once ROOT . '/sys/inc/cms_updates.lib.php';
if (empty($_SESSION['user']) || (int)$_SESSION['user']['status'] !== 4) { $_SESSION['errors'] = __('Permission denied'); redirect('/admin/'); }
$errors = array(); $force = false; $notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!atm_admin_csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) $errors[] = __('Session expired, please reload the page');
	elseif ((string)($_POST['action'] ?? '') === 'check') { $force = true; atm_admin_audit('cms_update_checked', 'repository: ' . atm_cms_updates_repository()); }
	elseif ((string)($_POST['action'] ?? '') === 'apply') {
		if (empty($_POST['confirm_backup'])) {
			$errors[] = 'Подтвердите, что резервная копия сайта и базы данных создана.';
		} else {
			$update = atm_cms_updates_check(true);
			if (empty($update['update_available'])) {
				$errors[] = 'Для текущей версии обновление не найдено.';
			} else {
				$result = atm_cms_updates_apply();
				if (empty($result['ok'])) {
					$errors[] = 'Обновление не выполнено: ' . $result['error'];
					atm_admin_audit('cms_update_failed', $result['error']);
				} else {
					atm_admin_audit('cms_updated', 'files: ' . (int)$result['files'] . '; migrations: ' . (int)$result['migrations'] . '; backup: ' . $result['backup']);
					redirect('/admin/updates.php?updated=1');
				}
			}
		}
	}
}
$update = isset($update) ? $update : atm_cms_updates_check($force); $pageTitle = __('CMS updates'); $pageNav = $pageTitle; $pageNavr = '';
if (!empty($_GET['updated'])) $notice = 'Файлы CMS обновлены. Перед работой с сайтом проверьте основные страницы и журнал действий.';
include_once ROOT . '/admin/template/header.php';
?>
<style>.cms-update-card{max-width:860px}.cms-update-grid{display:grid;grid-template-columns:190px 1fr;gap:10px 18px;margin:18px 0}.cms-update-grid dt{font-weight:bold}.cms-update-grid dd{margin:0}.cms-update-state{display:inline-block;padding:7px 12px;border-radius:3px;font-weight:bold}.cms-update-state.ok{background:#e7f4df;color:#397000}.cms-update-state.new{background:#fff1c7;color:#9a6200}.cms-update-note,.cms-update-warning{margin-top:20px;padding:13px 15px;border-left:4px solid #3573a8;background:#f4f8fb;line-height:1.55}.cms-update-warning{border-color:#d47b00;background:#fff6dc}.cms-update-changes{margin:20px 0}.cms-update-changes h3{margin:0 0 8px}.cms-update-changes ul{margin:8px 0 0;padding-left:20px}.cms-update-changes li{margin:6px 0}.cms-update-release{white-space:pre-wrap;max-height:240px;overflow:auto;padding:12px;background:#f7f7f7;border:1px solid #ddd}.cms-update-confirm{display:block;margin:12px 0;font-weight:bold}</style>
<?php foreach ($errors as $error): ?><div class="warning"><?php echo h($error); ?></div><?php endforeach; ?>
<?php if ($notice): ?><div class="success"><?php echo h($notice); ?></div><?php endif; ?>
<div class="list cms-update-card"><div class="title"><?php echo h(__('CMS updates')); ?></div><div class="level1"><div class="items"><dl class="cms-update-grid">
<dt><?php echo h(__('Current version')); ?></dt><dd><?php echo h($update['current_version']); ?></dd>
<dt><?php echo h(__('Version in GitHub')); ?></dt><dd><?php echo h($update['remote_version'] ?: __('Unavailable')); ?></dd>
<dt><?php echo h(__('Repository')); ?></dt><dd><a href="https://github.com/<?php echo h(atm_cms_updates_repository()); ?>" target="_blank" rel="noopener noreferrer">github.com/<?php echo h(atm_cms_updates_repository()); ?></a></dd>
<?php if ($update['commit']): ?><dt><?php echo h(__('Latest commit')); ?></dt><dd><a href="<?php echo h($update['commit_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo h($update['commit']); ?></a><?php echo $update['commit_date'] ? ' — ' . h($update['commit_date']) : ''; ?></dd><?php endif; ?>
<dt><?php echo h(__('Status')); ?></dt><dd><span class="cms-update-state <?php echo $update['update_available'] ? 'new' : 'ok'; ?>"><?php echo h($update['update_available'] ? __('Update available') : __('Up to date')); ?></span></dd>
<dt><?php echo h(__('Last checked')); ?></dt><dd><?php echo h(date('d.m.Y H:i:s', (int)$update['checked_at'])); ?></dd></dl>
<?php if ($update['error']): ?><div class="warning clean"><?php echo h($update['error']); ?></div><?php endif; ?>
<form method="post" action="updates.php"><input type="hidden" name="csrf_token" value="<?php echo h(atm_admin_csrf_token()); ?>" /><input type="hidden" name="action" value="check" /><input class="save" type="submit" value="<?php echo h(__('Check for updates')); ?>" /></form>
<?php if (!empty($update['release']['notes'])): ?><section class="cms-update-changes"><h3>Изменения в релизе <?php echo h($update['release']['name']); ?></h3><div class="cms-update-release"><?php echo nl2br(h($update['release']['notes'])); ?></div><?php if (!empty($update['release']['url'])): ?><p><a href="<?php echo h($update['release']['url']); ?>" target="_blank" rel="noopener noreferrer">Открыть релиз на GitHub</a></p><?php endif; ?></section><?php endif; ?>
<?php if (!empty($update['changes'])): ?><section class="cms-update-changes"><h3>Последние изменения кода</h3><ul><?php foreach ($update['changes'] as $change): ?><li><?php if (!empty($change['url'])): ?><a href="<?php echo h($change['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo h($change['sha']); ?></a> — <?php endif; ?><?php echo h($change['message']); ?></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if ($update['update_available']): ?><form method="post" action="updates.php" onsubmit="return confirm('Обновление заменит файлы CMS и при необходимости применит безопасные миграции базы данных. Убедитесь, что резервная копия сайта и базы данных создана. Продолжить?');"><input type="hidden" name="csrf_token" value="<?php echo h(atm_admin_csrf_token()); ?>" /><input type="hidden" name="action" value="apply" /><div class="cms-update-warning"><strong>Внимание.</strong> Обновление заменит файлы CMS из официального репозитория. Возможны конфликты с доработками и ошибки после обновления. Перед запуском обязательно создайте резервную копию файлов сайта и базы данных. <strong>Миграции базы данных:</strong> выполняются только новые SQL-файлы из <code>sys/migrations</code>; они добавляют или изменяют структуру и фиксируются в журнале. Операции удаления данных и таблиц запрещены. Настройки, загруженные файлы, кэш, журналы, файл .htaccess и каталог установки не заменяются.</div><label class="cms-update-confirm"><input type="checkbox" name="confirm_backup" value="1" required /> Резервная копия сайта и базы данных создана</label><input class="save" type="submit" value="Обновить CMS" /></form><?php else: ?><div class="cms-update-note"><strong>Обновление файлов.</strong> Кнопка появится после обнаружения новой версии.</div><?php endif; ?>
</div></div></div>
<?php include_once ROOT . '/admin/template/footer.php'; ?>
