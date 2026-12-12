<?php

define('ROOT', dirname(__DIR__));

class AtmUrl
{
    public function __invoke($url, $notRoot = false, $useLang = true)
    {
        return ($notRoot ? 'relative:' : 'root:') . $url . ($useLang ? ':lang' : ':plain');
    }
}

require ROOT . '/sys/inc/helpers.lib.php';

function html_attributes_check($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}

$attributes = atm_html_attributes(array('class' => 'card', 'data-title' => '"<safe>'));
html_attributes_check($attributes === 'class="card" data-title="&quot;&lt;safe&gt;" ', 'HTML attributes were not escaped or formatted correctly.');
html_attributes_check(atm_html_attributes('invalid') === '', 'Non-array HTML attributes were accepted.');
html_attributes_check(get_link('Read', '/news/', array('class' => 'card')) === '<a class="card" href="root:/news/:lang">Read</a>', 'Link markup changed during attribute extraction.');
html_attributes_check(get_img('/cover.png', array('alt' => 'Cover')) === '<img  alt="Cover" src="root:/cover.png:plain" />', 'Image markup changed during attribute extraction.');

echo "HTML attribute helper checks passed (4 assertions).\n";
