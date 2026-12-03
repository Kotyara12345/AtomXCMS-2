<?php

/** Validates the portable representation stored for a promo code. */
class ShopPromoCode
{
    public static function normalize($code)
    {
        $code = strtoupper(trim((string)$code));
        $code = preg_replace('/[^A-Z0-9_-]/', '', $code);

        if (strlen($code) < 2 || strlen($code) > 64) {
            return '';
        }

        return $code;
    }

    /**
     * Converts comma- or whitespace-separated positive identifiers into an
     * id => id map for fast membership checks in promotion restrictions.
     */
    public static function idSet($value)
    {
        $ids = array();
        foreach (preg_split('/[,\s]+/', (string)$value) as $id) {
            if ($id === '' || !ctype_digit($id)) {
                continue;
            }

            $id = (int)$id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return $ids;
    }
}
