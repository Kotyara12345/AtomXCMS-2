<?php

/** Parses the administrator payment-method setting. */
class ShopPaymentMethods
{
    public static function all($raw)
    {
        $methods = array();
        foreach (preg_split('/\r\n|\r|\n/', (string)$raw) as $line) {
            $method = self::parse($line);
            if ($method !== null) {
                $methods[$method['code']] = $method;
            }
        }

        return $methods ?: self::defaults();
    }

    private static function parse($line)
    {
        $parts = explode('|', trim((string)$line), 2);
        $code = strtolower(trim($parts[0]));
        if ($code === '' || !preg_match('/^[a-z0-9_\-]+$/', $code)) {
            return null;
        }

        $title = isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : $code;
        return array('code' => $code, 'title' => $title);
    }

    private static function defaults()
    {
        return array(
            'cash' => array('code' => 'cash', 'title' => 'Наличными при получении'),
            'transfer' => array('code' => 'transfer', 'title' => 'Банковский перевод'),
        );
    }
}
