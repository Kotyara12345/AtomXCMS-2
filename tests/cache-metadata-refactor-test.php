<?php

define('ROOT', dirname(__DIR__));
define('DS', DIRECTORY_SEPARATOR);

require ROOT . '/sys/inc/cache.class.php';

function cache_metadata_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

$cache = new Cache;
$isMetaFile = new ReflectionMethod('Cache', '_isMetaFile');
$isMetaFile->setAccessible(true);
$isMetadatasFile = new ReflectionMethod('Cache', '_isMetadatasFile');
$isMetadatasFile->setAccessible(true);
$matchesTags = new ReflectionMethod('Cache', '_matchesCacheTags');
$matchesTags->setAccessible(true);

cache_metadata_check($isMetaFile->invoke($cache, 'page__meta__home'), 'Metadata cache file was not recognized.');
cache_metadata_check(!$isMetaFile->invoke($cache, 'page__home'), 'Regular cache file was recognized as metadata.');
cache_metadata_check($isMetadatasFile->invoke($cache, 'page__meta__home'), 'Legacy metadata check is not delegated correctly.');
cache_metadata_check($matchesTags->invoke($cache, array('module_news', 'home'), array('module_news'), true), 'All-tag matching rejected a present tag.');
cache_metadata_check(!$matchesTags->invoke($cache, array('module_news'), array('module_news', 'home'), true), 'All-tag matching accepted a missing tag.');
cache_metadata_check($matchesTags->invoke($cache, array('module_news'), array('home', 'module_news'), false), 'Any-tag matching rejected a present tag.');
cache_metadata_check(!$matchesTags->invoke($cache, array('module_news'), array(), false), 'Any-tag matching accepted an empty set.');
cache_metadata_check($matchesTags->invoke($cache, array('module_news'), array(), true), 'All-tag matching rejected an empty set.');

echo "Cache metadata refactor checks passed (8 assertions).\n";
