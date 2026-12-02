<?php
require_once dirname(dirname(__DIR__)) . '/sys/inc/phone.lib.php';

class ShopPhoneValidator
{
    public static function valid($phone)
    {
        return AtmPhone::valid($phone);
    }
}
