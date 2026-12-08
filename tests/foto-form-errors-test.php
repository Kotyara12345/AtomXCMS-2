<?php
$root = dirname(__DIR__);
$source = (string)file_get_contents($root . '/modules/foto/index.php');

function foto_form_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

foto_form_check(substr_count($source, '$this->storeFormErrors(') === 4, 'Photo add and edit flows do not share form-error persistence.');
foto_form_check(strpos($source, '$data = array_merge($defaults, $_POST);') !== false, 'Shared photo form storage does not preserve submitted values.');
foto_form_check(strpos($source, "\$data['errors'] = \$errors;") !== false, 'Shared photo form storage lost errors.');
foto_form_check(strpos($source, "\$in_cat = \$entity->getCategory_id();") !== false, 'Photo update fallback reads an undefined record instead of loaded entity category.');
foto_form_check(strpos($source, "\$selectedCatId = (!empty(\$data['in_cat'])) ? \$data['in_cat'] : \$entity->getCategory_id();") !== false, 'Photo edit form does not restore submitted category after validation error.');
foto_form_check(substr_count($source, '$this->deletePhotoFiles(') === 3, 'Photo replacement and deletion do not share file cleanup.');
foto_form_check(strpos($source, '$entity->setFilename($newFilename)->save();') < strpos($source, '$this->deletePhotoFiles($oldFilename);'), 'Photo replacement removes the old image before saving the new one.');

echo "Foto form-error checks passed (7 assertions).\n";
