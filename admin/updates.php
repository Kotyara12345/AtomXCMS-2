<?php
include_once '../sys/boot.php';
include_once ROOT . '/admin/inc/adm_boot.php';
include_once ROOT . '/sys/inc/cms_updates.lib.php';
if (empty($_SESSION['user']) || (int)$_SESSION['user']['status'] !== 4) { $_SESSION['errors'] = __('Permission denied'); redirect('/admin/'); }
$errors = array(); $force = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!atm_admin_csrf_check(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) $errors[] = __('Session expired, please reload the page');
	elseif ((string)($_POST['action'] ?? '') === 'check') { $force = true; atm_admin_audit('cms_update_checked', 'repository: ' . atm_cms_updates_repository()); }
}
$update = atm_cms_updates_check($force); $pageTitle = __('CMS updates'); $pageNav = $pageTitle; $pageNavr = '';
include_once ROOT . '/admin/template/header.php';
?>
<style>.cms-update-card{max-width:860px}.cms-update-grid{display:grid;grid-template-columns:190px 1fr;gap:10px 18px;margin:18px 0}.cms-update-grid dt{font-weight:bold}.cms-update-grid dd{margin:0}.cms-update-state{display:inline-block;padding:7px 12px;border-radius:3px;font-weight:bold}.cms-update-state.ok{background:#e7f4df;color:#397000}.cms-update-state.new{background:#fff1c7;color:#9a6200}.cms-update-note{margin-top:20px;padding:13px 15px;border-left:4px solid #3573a8;background:#f4f8fb;line-height:1.55}</style>
<?php foreach ($errors as $error): ?><div class="warning"><?php echo h($error); ?></div><?php endforeach; ?>
<div class="list cms-update-card"><div class="title"><?php echo h(__('CMS updates')); ?></div><div class="level1"><div class="items"><dl class="cms-update-grid">
<dt><?php echo h(__('Current version')); ?></dt><dd><?php echo h($update['current_version']); ?></dd>
<dt><?php echo h(__('Version in GitHub')); ?></dt><dd><?php echo h($update['remote_version'] ?: __('Unavailable')); ?></dd>
<dt><?php echo h(__('Repository')); ?></dt><dd><a href="https://github.com/<?php echo h(atm_cms_updates_repository()); ?>" target="_blank" rel="noopener noreferrer">github.com/<?php echo h(atm_cms_updates_repository()); ?></a></dd>
<?php if ($update['commit']): ?><dt><?php echo h(__('Latest commit')); ?></dt><dd><a href="<?php echo h($update['commit_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo h($update['commit']); ?></a><?php echo $update['commit_date'] ? ' — ' . h($update['commit_date']) : ''; ?></dd><?php endif; ?>
<dt><?php echo h(__('Status')); ?></dt><dd><span class="cms-update-state <?php echo $update['update_available'] ? 'new' : 'ok'; ?>"><?php echo h($update['update_available'] ? __('Update available') : __('Up to date')); ?></span></dd>
<dt><?php echo h(__('Last checked')); ?></dt><dd><?php echo h(date('d.m.Y H:i:s', (int)$update['checked_at'])); ?></dd></dl>
<?php if ($update['error']): ?><div class="warning clean"><?php echo h($update['error']); ?></div><?php endif; ?>
<form method="post" action="updates.php"><input type="hidden" name="csrf_token" value="<?php echo h(atm_admin_csrf_token()); ?>" /><input type="hidden" name="action" value="check" /><input class="save" type="submit" value="<?php echo h(__('Check for updates')); ?>" /></form>
<div class="cms-update-note"><strong><?php echo h(__('Safe update process')); ?>.</strong> <?php echo h(__('This page does not download or execute code from the Internet. Update CMS files through the deployment process (Git or hosting panel), create a backup, then return here to verify the installed version.')); ?></div>
</div></div></div>
<?php include_once ROOT . '/admin/template/footer.php'; ?>
