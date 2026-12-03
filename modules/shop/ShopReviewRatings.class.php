<?php

class ShopReviewRatings
{
    public static function all($productIds)
    {
        $ids = self::productIds($productIds);
        if (!$ids || !ShopHelper::ensureReviewsTable()) {
            return array();
        }

        $table = ShopHelper::table('reviews');
        $rows = ShopHelper::db()->query("SELECT `product_id`, AVG(`rating`) AS avg_rating, COUNT(*) AS cnt
            FROM `{$table}` WHERE `active` = 1 AND `product_id` IN (" . implode(',', $ids) . ')
            GROUP BY `product_id`');

        $ratings = array();
        foreach ($rows as $row) {
            $ratings[(int)$row['product_id']] = array(
                'avg' => round((float)$row['avg_rating'], 1),
                'count' => (int)$row['cnt'],
            );
        }

        return $ratings;
    }

    public static function one($id)
    {
        $id = (int)$id;
        $ratings = self::all(array($id));
        return isset($ratings[$id]) ? $ratings[$id] : array('avg' => 0.0, 'count' => 0);
    }

    private static function productIds($productIds)
    {
        $ids = array();
        foreach ((array)$productIds as $productId) {
            $productId = (int)$productId;
            if ($productId > 0) {
                $ids[$productId] = $productId;
            }
        }

        return array_values($ids);
    }
}
