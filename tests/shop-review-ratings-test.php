<?php

class ShopReviewRatingsDbStub
{
    public $query = '';

    public function query($query)
    {
        $this->query = $query;
        return array(
            array('product_id' => 3, 'avg_rating' => '4.26', 'cnt' => '7'),
        );
    }
}

class ShopHelper
{
    public static $db;
    public static function ensureReviewsTable() { return true; }
    public static function table($name) { return 'shop_' . $name; }
    public static function db() { return self::$db; }
}

require_once dirname(__DIR__) . '/modules/shop/ShopReviewRatings.class.php';

function shop_review_ratings_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

ShopHelper::$db = new ShopReviewRatingsDbStub();
$ratings = ShopReviewRatings::all(array(3, '3', 0, -1, 5));
shop_review_ratings_check($ratings === array(3 => array('avg' => 4.3, 'count' => 7)), 'Ratings must be rounded and indexed by product id.');
shop_review_ratings_check(strpos(ShopHelper::$db->query, 'IN (3,5)') !== false, 'Product ids must be positive and deduplicated.');
shop_review_ratings_check(ShopReviewRatings::all(array(0, '0', -2)) === array(), 'Non-positive product ids must not query ratings.');
shop_review_ratings_check(ShopReviewRatings::one(9) === array('avg' => 0.0, 'count' => 0), 'Missing rating must use the default structure.');

echo "Shop review ratings checks passed (4 assertions).\n";
