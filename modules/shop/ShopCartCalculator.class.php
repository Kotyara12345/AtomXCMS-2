<?php

/**
 * Pure cart arithmetic, kept separate from session and promotion handling.
 */
class ShopCartCalculator
{
    /**
     * Retains only positive variant identifiers and quantities from session
     * and persisted cart payloads.
     */
    public static function normalize($cart)
    {
        if (!is_array($cart)) {
            return array();
        }

        $clean = array();
        foreach ($cart as $variantId => $quantity) {
            $variantId = (int)$variantId;
            $quantity = (int)$quantity;
            if ($variantId > 0 && $quantity > 0) {
                $clean[$variantId] = $quantity;
            }
        }

        return $clean;
    }

    public static function summarize($items)
    {
        $subtotal = 0.0;
        $quantity = 0;
        foreach ($items as $item) {
            $subtotal += (float)$item['total'];
            $quantity += (int)$item['quantity'];
        }
        return array('subtotal' => $subtotal, 'quantity' => $quantity);
    }
}
