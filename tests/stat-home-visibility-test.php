<?php
$root = dirname(__DIR__);
$source = (string)file_get_contents($root . '/modules/stat/index.php');

function stat_home_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

stat_home_check(strpos($source, 'return $this->setHomeVisibility($id, true);') !== false, 'On-home action does not use the shared state change.');
stat_home_check(strpos($source, 'return $this->setHomeVisibility($id, false);') !== false, 'Off-home action does not use the shared state change.');
stat_home_check(strpos($source, "\$this->ACL->turn(array(\$this->module, 'on_home'));") !== false, 'Shared state change lost the ACL check.');
stat_home_check(strpos($source, "\$entity->setView_on_home(\$visible ? '1' : '0');") !== false, 'Shared state change does not preserve visibility values.');
stat_home_check(strpos($source, "if (\$id < 1) redirect('/' . \$this->module . '/');") !== false, 'Shared state change lost invalid-ID redirect.');
stat_home_check(substr_count($source, '$this->validateAdditionalFields($errors)') === 2, 'Add and edit flows do not share additional-field validation.');
stat_home_check(substr_count($source, '$this->saveAdditionalFields(') === 2, 'Add and edit flows do not share additional-field saving.');
stat_home_check(strpos($source, '$this->storeFormErrors($errors, array_merge($form_fields, $_POST));') !== false, 'Add form does not share validation-error persistence.');
stat_home_check(strpos($source, '$this->storeFormErrors($errors, $form);') !== false, 'Edit form does not share validation-error persistence.');

echo "Stat home visibility checks passed (9 assertions).\n";
