<?php
$root = dirname(__DIR__);
$source = (string)file_get_contents($root . '/modules/forum/index.php');

function forum_lock_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

forum_lock_check(strpos($source, 'return $this->setThemeLockStatus($id_theme, true);') !== false, 'Lock action does not use the shared state change.');
forum_lock_check(strpos($source, 'return $this->setThemeLockStatus($id_theme, false);') !== false, 'Unlock action does not use the shared state change.');
forum_lock_check(strpos($source, "\$value = \$locked ? '1' : '0';") !== false, 'Shared state change does not preserve lock values.');
forum_lock_check(substr_count($source, 'setLocked($value)') === 2, 'Theme and posts must receive the same lock value.');
forum_lock_check(strpos($source, "\$this->ACL->turn(array('forum', 'close_themes', \$theme->getId_forum()));") !== false, 'Shared state change lost the ACL check.');
forum_lock_check(strpos($source, "\$this->Cache->clean(CACHE_MATCHING_ANY_TAG, array('theme_id_' . \$id_theme));") !== false, 'Shared state change lost cache invalidation.');
forum_lock_check(strpos($source, "\$action = \$locked ? 'lock' : 'unlock';") !== false, 'Shared state change lost action logging.');
forum_lock_check(strpos($source, 'return $this->setThemeImportantStatus($id, true);') !== false, 'Important action does not use the shared state change.');
forum_lock_check(strpos($source, 'return $this->setThemeImportantStatus($id, false);') !== false, 'Unimportant action does not use the shared state change.');
forum_lock_check(strpos($source, "\$theme->setImportant(\$important ? '1' : '0');") !== false, 'Shared importance change does not preserve values.');
forum_lock_check(strpos($source, "\$this->ACL->turn(array('forum', 'important_themes'));") !== false, 'Shared importance change lost the ACL check.');
forum_lock_check(strpos($source, "\$action = \$important ? 'important' : 'unimportant';") !== false, 'Shared importance change lost action logging.');
forum_lock_check(strpos($source, "\$logThemeId = \$important ? \$theme->getId() : \$theme->getId_forum();") !== false, 'Shared importance change changed legacy log identifiers.');
forum_lock_check(strpos($source, 'return $this->moveForum($id_forum, true);') !== false, 'Move-up action does not use the shared movement.');
forum_lock_check(strpos($source, 'return $this->moveForum($id_forum, false);') !== false, 'Move-down action does not use the shared movement.');
forum_lock_check(strpos($source, "\$comparison = \$up ? '<' : '>';" ) !== false, 'Shared movement does not preserve direction comparison.');
forum_lock_check(strpos($source, "\$order = \$up ? 'pos DESC' : 'pos';") !== false, 'Shared movement does not preserve nearest-forum ordering.');
forum_lock_check(strpos($source, 'if ($id_forum < 1) redirect(\'/forum/\');') !== false, 'Shared movement does not reject invalid forum IDs.');
forum_lock_check(strpos($source, "\$action = \$up ? 'uping' : 'down';") !== false, 'Shared movement does not preserve action logging.');
forum_lock_check(strpos($source, "\$this->Cache->clean(CACHE_MATCHING_TAG, array('forum_id_' . \$id_forum));") !== false, 'Shared movement lost cache invalidation.');
forum_lock_check(substr_count($source, '$this->requireForumUser();') === 3, 'Forum management actions do not share the authentication guard.');
forum_lock_check(substr_count($source, '$this->storeForumFormErrors($errors,') === 6, 'Forum forms do not share validation-error persistence.');
forum_lock_check(substr_count($source, '$this->normalizeThemeFields();') === 2, 'Theme forms do not share field normalization.');
forum_lock_check(strpos($source, "'description' => trim(mb_substr((string)(\$_POST['description'] ?? ''), 0, 128))") !== false, 'Theme description normalization is not safe for a missing field.');
forum_lock_check(strpos($source, '$this->collectThemeGroups($groups, true);') !== false, 'Theme creation does not preserve administrator exclusion.');
forum_lock_check(strpos($source, '$this->collectThemeGroups($groups);') !== false, 'Theme editing does not share selected-group collection.');
forum_lock_check(strpos($source, 'if ($excludeAdministrators) unset($groups[4]);') !== false, 'Shared group collection lost administrator exclusion.');
forum_lock_check(substr_count($source, '$this->normalizePostText();') === 3, 'Theme and post forms do not share message normalization.');
forum_lock_check(strpos($source, "return trim((string)(\$_POST['main_text'] ?? ''));" ) !== false, 'Shared message normalization is not safe for a missing field.');

echo "Forum theme locking checks passed (29 assertions).\n";
