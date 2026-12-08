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

class AtmProfileInput
{
    public static function limit($value, $length)
    {
        return mb_substr((string)$value, 0, (int)$length);
    }

    public static function email($email)
    {
        return trim(self::limit($email, 60));
    }

    public static function integer($value, $length)
    {
        return (int)self::limit($value, $length);
    }

    public static function gender($value)
    {
        if ($value === '1') return 'm';
        if ($value === '2') return 'f';

        return '';
    }

    public static function timezone($value)
    {
        $timezone = (int)$value;
        return ($timezone >= -12 && $timezone <= 12) ? $timezone : 0;
    }

    /**
     * Normalize the profile fields shared by user and administrator edits.
     */
    public static function profile($values)
    {
        return array(
            'email' => self::email($values['email'] ?? ''),
            'icq' => self::limit($values['icq'] ?? '', 12),
            'jabber' => self::limit($values['jabber'] ?? '', 100),
            'city' => self::limit($values['city'] ?? '', 50),
            'telephone' => AtmPhone::normalize($values['telephone'] ?? ''),
            'byear' => self::integer($values['byear'] ?? '', 4),
            'bmonth' => self::integer($values['bmonth'] ?? '', 2),
            'bday' => self::integer($values['bday'] ?? '', 2),
            'url' => self::limit($values['url'] ?? '', 60),
            'about' => self::limit($values['about'] ?? '', 1000),
            'signature' => self::limit($values['signature'] ?? '', 500),
        );
    }
}
