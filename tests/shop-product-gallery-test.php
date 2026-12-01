<?php
/**
 * Product gallery template regression checks without a database.
 *
 *     php tests/shop-product-gallery-test.php
 */

$root = dirname(__DIR__);
$assertions = 0;
$failures = array();

function atm_test_assert($condition, $message)
{
    global $assertions, $failures;
    $assertions++;
    if (!$condition) $failures[] = $message;
}

$html = (string)file_get_contents($root . '/modules/shop/install_template/html/product.html');
foreach (array(
    'data-gallery-dialog-prev',
    'data-gallery-dialog-next',
    'data-gallery-dialog-count',
    'data-gallery-dialog-download',
    'data-gallery-dialog-thumbs',
    'data-gallery-dialog-loader',
    'data-gallery-dialog-error',
    'function preloadNearby',
    'function setZoom',
    'function renderDialogThumbs',
    "event.key !== 'ArrowLeft'",
    "event.pointerType === 'touch'",
    "dialogImage.addEventListener('wheel'",
    "dialogImage.addEventListener('touchmove'",
    "galleryDialog.addEventListener('close'",
) as $needle) {
    atm_test_assert(strpos($html, $needle) !== false,
        'product.html is missing gallery behaviour: ' . $needle);
}

$css = (string)file_get_contents($root . '/modules/shop/install_template/css/shop.css');
foreach (array(
    '.product-image-dialog__loader',
    '.product-image-dialog__error',
    '.product-image-dialog__thumbs',
    '.product-image-dialog__thumb',
    '.product-image-dialog__download',
    '@media (prefers-reduced-motion: reduce)',
    '@keyframes product-gallery-spin',
) as $needle) {
    atm_test_assert(strpos($css, $needle) !== false,
        'shop.css is missing gallery style: ' . $needle);
}

if ($failures) {
    echo "FAIL\n- " . implode("\n- ", $failures) . "\n";
    echo $assertions . " assertions\n";
    exit(1);
}

echo "OK\n" . $assertions . " assertions\n";
