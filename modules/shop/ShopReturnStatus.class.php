<?php

/**
 * Return state labels used by the customer and administration interfaces.
 */
class ShopReturnStatus
{
    public static function all()
    {
        return array(
            'new' => 'Оформлен',
            'received' => 'Принят на склад',
            'refunded' => 'Деньги возвращены',
            'cancelled' => 'Отменён',
        );
    }

    public static function label($status)
    {
        $statuses = self::all();
        return isset($statuses[$status]) ? $statuses[$status] : (string)$status;
    }
}
