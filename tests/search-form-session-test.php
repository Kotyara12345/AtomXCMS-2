<?php

$source = file_get_contents(__DIR__ . '/../modules/search/index.php');
$assertions = 0;

function search_form_check($condition, $message)
{
    global $assertions;
    $assertions++;
    if (!$condition) throw new RuntimeException($message);
}

search_form_check(strpos($source, "\$searchQuery = isset(\$_SESSION['search_query']) ? (string) \$_SESSION['search_query'] : '';") !== false, 'Search form does not provide a default query for a first visit.');
search_form_check(strpos($source, "\$selectedModules = isset(\$_SESSION['m']) && is_array(\$_SESSION['m']) ? \$_SESSION['m'] : array();") !== false, 'Search form does not provide a safe default module list.');
search_form_check(strpos($source, "foreach (\$selectedModules as \$m)") !== false, 'Search form still iterates an uninitialised session value.');

echo "Search form session checks passed ({$assertions} assertions).\n";
