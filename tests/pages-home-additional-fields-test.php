<?php

$source = file_get_contents(__DIR__ . '/../modules/pages/index.php');
$assertions = 0;

function pages_home_check($condition, $message)
{
    global $assertions;
    $assertions++;
    if (!$condition) throw new RuntimeException($message);
}

pages_home_check(strpos($source, "foreach (array('news', 'stat', 'loads') as \$module)") !== false, 'Homepage does not process all supported material modules through one additional-fields flow.');
pages_home_check(strpos($source, "\$this->AddFields->mergeRecords(\$mod_mats[\$module], false, \$module)") !== false, 'Homepage additional-fields flow does not merge each module collection.');
pages_home_check(substr_count($source, 'mergeRecords($mod_mats[') === 1, 'Homepage has duplicated additional-fields merging branches.');

echo "Pages homepage additional-fields checks passed ({$assertions} assertions).\n";
