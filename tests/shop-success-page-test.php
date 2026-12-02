<?php
$template = (string)file_get_contents(dirname(__DIR__) . '/modules/shop/install_template/html/success.html');
if (strpos($template, 'Спасибо! Заказ оформлен') === false) throw new RuntimeException('Success page does not thank the customer');
if (strpos($template, 'Менеджер свяжется с вами') === false) throw new RuntimeException('Success page does not explain the next manager contact');
echo "Shop success page checks passed (2 assertions).\n";
