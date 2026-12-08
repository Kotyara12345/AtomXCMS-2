<?php
$root = dirname(__DIR__);
$source = (string)file_get_contents($root . '/modules/loads/index.php');

function loads_home_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

loads_home_check(strpos($source, 'return $this->setHomeVisibility($id, true);') !== false, 'On-home action does not use the shared state change.');
loads_home_check(strpos($source, 'return $this->setHomeVisibility($id, false);') !== false, 'Off-home action does not use the shared state change.');
loads_home_check(strpos($source, "\$this->ACL->turn(array(\$this->module, 'on_home'));") !== false, 'Shared state change lost the ACL check.');
loads_home_check(strpos($source, "\$entity->setView_on_home(\$visible ? '1' : '0');") !== false, 'Shared state change does not preserve visibility values.');
loads_home_check(strpos($source, "if (\$id < 1) redirect('/' . \$this->module . '/');") !== false, 'Shared state change lost invalid-ID redirect.');
loads_home_check(substr_count($source, '$this->validateAdditionalFields($errors)') === 2, 'Add and edit flows do not share additional-field validation.');
loads_home_check(substr_count($source, '$this->saveAdditionalFields(') === 2, 'Add and edit flows do not share additional-field saving.');
loads_home_check(substr_count($source, '$this->storeFormErrors($errors, $form)') === 2, 'Add and edit flows do not share validation-error persistence.');
loads_home_check(strpos($source, "\$_SESSION['FpsForm']['errors'] = \$errors;") !== false, 'Shared form-error storage lost the errors payload.');

echo "Loads home visibility checks passed (9 assertions).\n";
