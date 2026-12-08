<?php
$root = dirname(__DIR__);
$source = (string)file_get_contents($root . '/modules/news/index.php');

function news_home_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

news_home_check(strpos($source, 'return $this->setHomeVisibility($id, true);') !== false, 'On-home action does not use the shared state change.');
news_home_check(strpos($source, 'return $this->setHomeVisibility($id, false);') !== false, 'Off-home action does not use the shared state change.');
news_home_check(strpos($source, "\$this->ACL->turn(array(\$this->module, 'on_home'));") !== false, 'Shared state change lost the ACL check.');
news_home_check(strpos($source, "\$entity->setView_on_home(\$visible ? '1' : '0');") !== false, 'Shared state change does not preserve visibility values.');
news_home_check(strpos($source, "if (\$id < 1) redirect('/' . \$this->module . '/');") !== false, 'Shared state change lost invalid-ID redirect.');
news_home_check(substr_count($source, '$this->validateAdditionalFields($errors)') === 2, 'Add and edit flows do not share additional-field validation.');
news_home_check(substr_count($source, '$this->saveAdditionalFields(') === 2, 'Add and edit flows do not share additional-field saving.');
news_home_check(strpos($source, '$this->storeFormErrors($errors, array_merge($form_fields, $_POST));') !== false, 'Add form does not share validation-error persistence.');
news_home_check(strpos($source, '$this->storeFormErrors($errors, $form);') !== false, 'Edit form does not share validation-error persistence.');

echo "News home visibility checks passed (9 assertions).\n";
