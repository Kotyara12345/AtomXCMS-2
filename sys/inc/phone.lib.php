<?php

/**
 * Small shared helpers for storing and validating international phone numbers.
 */
class AtmPhone
{
    public static function normalize($phone)
    {
        $phone = trim(mb_substr((string)$phone, 0, 32));
        if ($phone === '') {
            return '';
        }

        return (substr($phone, 0, 1) === '+' ? '+' : '')
            . preg_replace('/\D+/', '', $phone);
    }

    public static function valid($phone)
    {
        $digits = preg_replace('/\D+/', '', (string)$phone);
        return strlen($digits) >= 7 && strlen($digits) <= 15;
    }
}
