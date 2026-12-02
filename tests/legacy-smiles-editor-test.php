<?php
$root = dirname(__DIR__);
$smilesInfo = array();
$smilesList = array();
require $root . '/sys/img/smiles/fapos/info.php';
$parser = (string)file_get_contents($root . '/sys/inc/document_parser.class.php');

function legacy_smiles_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
legacy_smiles_check(count($smilesList) > (int)$smilesInfo['show_count'], 'Fixture does not contain hidden legacy smiles');
legacy_smiles_check(strpos($parser, 'array_slice($smilesList') === false, 'Editor still receives a truncated legacy smile list');
foreach ($smilesList as $smile) {
	legacy_smiles_check(is_file($root . '/sys/img/smiles/fapos/' . $smile['to']), 'Missing legacy smile asset: ' . $smile['to']);
}
echo 'Legacy smile editor checks passed (' . (2 + count($smilesList)) . " assertions).\n";
