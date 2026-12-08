<?php
$root = dirname(__DIR__);
require $root . '/sys/inc/validate.class.php';
require $root . '/sys/inc/phone.lib.php';

function users_phone_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
users_phone_check((bool)preg_match(V_PHONE, '+7 (999) 123-45-67'), 'International number with plus was rejected');
users_phone_check((bool)preg_match(V_PHONE, '+375 29 123-45-67'), 'Belarusian international number was rejected');
users_phone_check((bool)preg_match(V_PHONE, '+380 (67) 123-45-67'), 'Ukrainian international number was rejected');
users_phone_check((bool)preg_match(V_PHONE, '375291234567'), 'Digits-only phone was rejected');
users_phone_check(!preg_match(V_PHONE, '+7 abc 123'), 'Letters were accepted in a phone');
users_phone_check(!preg_match(V_PHONE, '+123'), 'Too short phone was accepted');
users_phone_check(AtmPhone::normalize('+375 (29) 123-45-67') === '+375291234567', 'Belarusian number was not normalized');
users_phone_check(AtmPhone::normalize('380 (67) 123-45-67') === '380671234567', 'Digits-only international number was not normalized');
users_phone_check(AtmPhone::valid('+380 (67) 123-45-67'), 'Shared validator rejected a Ukrainian number');
users_phone_check(AtmProfileInput::email('  user@example.test  ') === 'user@example.test', 'Profile e-mail was not trimmed.');
users_phone_check(AtmProfileInput::integer('20261', 4) === 2026, 'Profile integer must respect the field limit.');
users_phone_check(AtmProfileInput::gender('1') === 'm' && AtmProfileInput::gender('2') === 'f', 'Profile gender values were not normalized.');
users_phone_check(AtmProfileInput::gender('invalid') === '', 'Invalid profile gender value was accepted.');
users_phone_check(AtmProfileInput::timezone('-12') === -12 && AtmProfileInput::timezone('12') === 12, 'Valid timezone limits were changed.');
users_phone_check(AtmProfileInput::timezone('13') === 0, 'Invalid timezone was accepted.');
$profile = AtmProfileInput::profile(array(
    'email' => '  user@example.test  ',
    'telephone' => '+375 (29) 123-45-67',
    'url' => str_repeat('x', 61),
));
users_phone_check($profile['email'] === 'user@example.test', 'Shared profile normalization did not trim the e-mail.');
users_phone_check($profile['telephone'] === '+375291234567', 'Shared profile normalization did not normalize the telephone.');
users_phone_check(strlen($profile['url']) === 60, 'Shared profile normalization did not limit the URL.');

$source = (string)file_get_contents($root . '/modules/users/index.php');
users_phone_check(substr_count($source, "'pattern' => V_PHONE") === 3, 'User forms do not share the phone rule');
users_phone_check(substr_count($source, 'AtmPhone::normalize($telephone)') === 1, 'Registration does not preserve international phone formatting');
users_phone_check(strpos($source, 'normalizeTelephone') === false, 'Users module still contains a duplicate phone normalizer');
users_phone_check(substr_count($source, 'AtmProfileInput::profile(compact(') === 2, 'Profile edit forms do not share normalization.');
users_phone_check(substr_count($source, 'AtmProfileInput::email($email)') === 1, 'Registration does not share e-mail normalization.');
users_phone_check(strpos($source, 'AtmProfileInput::email($_POST[\'email\'])') !== false, 'Password recovery does not share e-mail normalization.');
users_phone_check(strpos($source, 'AtmProfileInput::limit($_POST[\'username\'], 30)') !== false, 'Password recovery does not share username limiting.');
users_phone_check(substr_count($source, 'AtmProfileInput::limit($confirm, 30)') === 3, 'Password confirmations do not share length limiting.');
users_phone_check(substr_count($source, 'AtmProfileInput::limit($newpassword, 30)') === 2, 'New passwords do not share length limiting.');
users_phone_check(substr_count($source, '$this->applyProfileFields($user, array_merge(') === 2, 'Profile update flows do not share field setters.');
users_phone_check(strpos($source, "'telephone' => 'setTelephone'") !== false, 'Shared profile setter map is incomplete.');
users_phone_check(substr_count($source, '$this->prepareAvatarUpload($errors)') === 2, 'Profile update flows do not share avatar validation.');
users_phone_check(substr_count($source, '$this->saveAvatarUpload(') === 2, 'Profile update flows do not share avatar saving.');
users_phone_check(substr_count($source, 'AtmProfileInput::gender($pol)') === 3, 'Profile forms do not share gender normalization.');
users_phone_check(substr_count($source, "AtmProfileInput::timezone(\$_POST['timezone'] ?? 0)") === 3, 'Profile forms do not share timezone normalization.');
users_phone_check(substr_count($source, '$this->validateAdditionalFields($errors)') === 3, 'User forms do not share additional-field validation.');
users_phone_check(substr_count($source, '$this->saveAdditionalFields(') === 3, 'User forms do not share additional-field saving.');
users_phone_check(substr_count($source, '$this->mergeAdditionalUserFields($user') === 4, 'User views do not share additional-field merging.');
users_phone_check(substr_count($source, '$this->getSelectedIds($id_msg)') === 2, 'Private-message deletion does not share selected ID parsing.');
users_phone_check(substr_count($source, '$this->requireAuthenticatedUser(') === 11, 'Protected user actions do not share the authentication guard.');
users_phone_check(substr_count($source, '$this->getPostedText(') === 6, 'Message senders do not share safe text input handling.');
users_phone_check(substr_count($source, '$this->storeFormErrors($errors, array(') === 2, 'Message senders do not share error persistence.');
echo "User phone validation checks passed (40 assertions).\n";
