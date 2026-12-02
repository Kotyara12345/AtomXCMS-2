<?php
$root = dirname(__DIR__);
$preset = (string)file_get_contents($root . '/sys/plugins/wysibb/public/fapos2.js');

function wysibb_smiles_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
wysibb_smiles_check(strpos($preset, 'smileList: (function') !== false, 'WysiBB does not provide the AtomX legacy smile list by default');
wysibb_smiles_check(strpos($preset, '/sys/img/smiles/fapos/') !== false, 'WysiBB legacy smiles use an incorrect asset path');
foreach (array('smile.gif', 'sorri.gif', 'wall.gif') as $asset) {
	wysibb_smiles_check(strpos($preset, $asset) !== false, 'WysiBB preset is missing ' . $asset);
	wysibb_smiles_check(is_file($root . '/sys/img/smiles/fapos/' . $asset), 'Missing WysiBB smile asset ' . $asset);
}
echo "WysiBB legacy smile checks passed (8 assertions).\n";
