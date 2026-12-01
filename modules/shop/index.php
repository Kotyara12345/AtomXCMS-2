<?php

require_once __DIR__ . '/shop.lib.php';

/**
 * Public storefront controller.
 */
#[\AllowDynamicProperties]
class ShopModule extends Module
{
    public $module_title = 'Магазин';
    public $template = 'shop';
    public $module = 'shop';

    /** @var bool */
    private $isProductPage = false;

    /** @var string */
    private $ogImageUrl = '';

    /** @var array */
    private $breadcrumbData = array();

    /** @var string */
    private $productStructuredData = '';

    /** @var string */
    private $prevPageUrl = '';

    /** @var string */
    private $nextPageUrl = '';

    /** @var array */
    private $productRating = array('avg' => 0.0, 'count' => 0);

    public function __construct($params)
    {
        parent::__construct($params);
        // Prices, stock and the active currency are dynamic; keep the module
        // out of the page cache until the cache key includes those values.
        $this->cached = false;
        if (!empty($_GET['ref']) && ShopHelper::loyaltyEnabled()) {
            $ref = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)$_GET['ref']));
            if ($ref !== '' && ShopHelper::loyaltyFindByReferral($ref)) {
                $_SESSION['shop_ref'] = $ref;
            }
        }
    }

    protected function setModel()
    {
        if (class_exists('ShopModel')) {
            $this->Model = new ShopModel();
        }
    }

    protected function getGlobalMarkers($html = '')
    {
        $markers = parent::getGlobalMarkers($html);
        $markers['shop_cart_count'] = ShopHelper::cartCount();
        $markers['shop_cart_url'] = get_url('/shop/cart/');
        return $markers;
    }

    /**
     * The shipped layouts print the "open_graph" marker inside <head>.
     * It carries the shop's Open Graph tags, JSON-LD and pagination links.
     */
    protected function getOpenGraphMarkup()
    {
        $markup = parent::getOpenGraphMarkup();

        if ($markup !== '' && $this->ogImageUrl !== '') {
            $markup = '<meta property="og:image" content="' . h($this->ogImageUrl) . '" />'
                . "\n" . $markup;
        }

        $links = '';
        if ($this->prevPageUrl !== '') {
            $links .= '<link rel="prev" href="' . h($this->prevPageUrl) . '" />' . "\n";
        }
        if ($this->nextPageUrl !== '') {
            $links .= '<link rel="next" href="' . h($this->nextPageUrl) . '" />' . "\n";
        }

        return $markup . $links . $this->productStructuredData
            . $this->buildBreadcrumbStructuredData();
    }

    protected function getOpenGraphType()
    {
        return $this->isProductPage ? 'product' : parent::getOpenGraphType();
    }

    /**
     * Internal catalogue search, filters and sorting must not compete with
     * category pages. The administrator can turn this off in the module
     * settings when the shop wants those URLs indexed.
     */
    protected function getRobotsMeta()
    {
        if ((int)ShopHelper::cfg('noindex_filters', 1) !== 1) {
            return parent::getRobotsMeta();
        }
        if ($this->isProductPage) {
            return parent::getRobotsMeta();
        }

        $filtered = false;
        if (isset($_GET['q']) && trim((string)$_GET['q']) !== '') $filtered = true;
        foreach (array('attr', 'price_min', 'price_max', 'in_stock', 'sort') as $key) {
            if (isset($_GET[$key]) && !empty($_GET[$key])) {
                $filtered = true;
                break;
            }
        }
        if (!$filtered && isset($_GET['page']) && (int)$_GET['page'] > 1) $filtered = true;

        return $filtered ? 'noindex, follow' : parent::getRobotsMeta();
    }

    /**
     * Unpaid orders return their stock after the configured time.
     * Request-driven like the sitemap cron; no system scheduler needed.
     */
    protected function _afterRender()
    {
        if (function_exists('fpsCron') && (int)ShopHelper::cfg('active', 1) === 1) {
            fpsCron('shopExpireOrders', 900);
            fpsCron('shopNotifyStock', 900);
            fpsCron('shopLowStockAlert', 86400);
            fpsCron('shopRemindCarts', 3600);
        }
        parent::_afterRender();
    }

    /* ---------------------------------------------------------------------
     * Catalogue
     * ------------------------------------------------------------------ */

    public function index($tag = null)
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        return $this->renderCatalog(null, 0, 'Каталог товаров');
    }

    public function category($id = null)
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $id = (int)$id;
        if ($id < 1) redirect('/shop/');

        $category = ShopHelper::getCategory($id);
        if (!$category || empty($category['active'])) $this->Parser->showHttpError();

        return $this->renderCatalog($category, $id, $category['title']);
    }

    public function landing($id = null)
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $slug = trim((string)$id);
        if ($slug === '') $this->Parser->showHttpError();

        $extension = (string)Config::read('hlu_extention');
        if ($extension !== '' && substr($slug, -strlen($extension)) === $extension) {
            $slug = substr($slug, 0, -strlen($extension));
        }

        $landing = ShopHelper::getLandingPage($slug, true);
        if (!$landing || empty($landing['categories'])) $this->Parser->showHttpError();

        return $this->renderCatalog(null, 0, $landing['title'], $landing);
    }

    public function search()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        return $this->renderCatalog(null, 0, 'Поиск по каталогу');
    }

    /**
     * YML feed for Yandex.Market and similar catalogues. Echoes raw XML:
     * Module::_view() would wrap it into the site layout.
     */
    public function yml()
    {
        if ((int)ShopHelper::cfg('yml_enabled', 1) !== 1) {
            $this->Parser->showHttpError();
        }

        header('Content-Type: application/xml; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        // The feed scans the whole catalogue, so keep a short file cache.
        // shortcut: stock changes from storefront orders appear after the TTL,
        // upgrade to per-product tags if the marketplace needs live stock.
        $cacheFile = ShopHelper::ymlCachePath();
        if ($cacheFile !== '' && is_file($cacheFile) && (time() - (int)filemtime($cacheFile)) < 600) {
            $mtime = (int)filemtime($cacheFile);
            $etag = '"' . dechex($mtime) . '-' . dechex((int)filesize($cacheFile)) . '"';
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
            header('ETag: ' . $etag);
            header('Cache-Control: public, max-age=600');

            $ifNoneMatch = trim((string)(isset($_SERVER['HTTP_IF_NONE_MATCH']) ? $_SERVER['HTTP_IF_NONE_MATCH'] : ''));
            $ifModifiedSince = trim((string)(isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) ? $_SERVER['HTTP_IF_MODIFIED_SINCE'] : ''));
            $etagValue = str_replace('"', '', $etag);
            $notModified = false;
            foreach (explode(',', $ifNoneMatch) as $candidate) {
                $candidate = trim($candidate);
                if (strpos($candidate, 'W/') === 0) $candidate = substr($candidate, 2);
                if (str_replace('"', '', $candidate) === $etagValue) {
                    $notModified = true;
                    break;
                }
            }
            if (!$notModified && $ifNoneMatch === '' && $ifModifiedSince !== '') {
                $since = strtotime($ifModifiedSince);
                $notModified = $since !== false && $since >= $mtime;
            }
            if ($notModified) {
                http_response_code(304);
                exit;
            }

            readfile($cacheFile);
            exit;
        }

        $xml = $this->buildYmlFeed();
        if ($cacheFile !== '') {
            $tmp = $cacheFile . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp, $xml) !== false) {
                @rename($tmp, $cacheFile);
            } else {
                @unlink($tmp);
            }
        }

        $mtime = $cacheFile !== '' && is_file($cacheFile) ? (int)filemtime($cacheFile) : time();
        $etag = $cacheFile !== '' && is_file($cacheFile)
            ? '"' . dechex($mtime) . '-' . dechex((int)filesize($cacheFile)) . '"'
            : '"' . md5($xml) . '"';
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('ETag: ' . $etag);
        header('Cache-Control: public, max-age=600');

        echo $xml;
        exit;
    }

    private function buildYmlFeed()
    {
        $currency = ShopHelper::activeCurrency();
        $code = $currency['code'];
        $rootUrl = rtrim(ShopHelper::absoluteUrl('/'), '/');
        $siteName = trim((string)Config::read('site_title'));
        if ($siteName === '' || strpos($siteName, '{{') !== false) {
            $siteName = trim((string)Config::read('title', 'shop'));
        }
        if ($siteName === '' || strpos($siteName, '{{') !== false) $siteName = 'Магазин';
        $salesNotes = trim((string)ShopHelper::cfg('yml_sales_notes', ''));

        $categories = ShopHelper::db()->query("SELECT `id`, `parent_id`, `title`
            FROM `" . ShopHelper::table('categories') . "` ORDER BY `position` ASC, `id` ASC");
        $products = ShopHelper::db()->query("SELECT p.`id`, p.`title`, p.`clean_url_title`,
                p.`category_id`, p.`short_description`, p.`description`, p.`image`
            FROM `" . ShopHelper::table('products') . "` p
            WHERE p.`active` = 1
            ORDER BY p.`id` ASC");
        $offers = ShopHelper::db()->query("SELECT v.`id`, v.`product_id`, v.`title` AS variant_title,
                v.`sku`, v.`stock`, v.`image` AS variant_image,
                vp.`price`, vp.`compare_price`
            FROM `" . ShopHelper::table('variants') . "` v
            INNER JOIN `" . ShopHelper::table('variant_prices') . "` vp
                ON vp.`variant_id` = v.`id` AND vp.`currency_code` = '" . ShopHelper::esc($code) . "'
            WHERE v.`active` = 1 AND vp.`price` > 0
            ORDER BY v.`product_id` ASC, v.`position` ASC, v.`id` ASC");
        $attributeRows = ShopHelper::db()->query("SELECT pav.`product_id`,
                a.`title` AS attribute_title, av.`title` AS value_title
            FROM `" . ShopHelper::table('product_attribute_values') . "` pav
            INNER JOIN `" . ShopHelper::table('attribute_values') . "` av ON av.`id` = pav.`attribute_value_id`
            INNER JOIN `" . ShopHelper::table('attributes') . "` a ON a.`id` = av.`attribute_id`
            WHERE av.`active` = 1 AND a.`active` = 1
            ORDER BY a.`position` ASC, a.`id` ASC, av.`position` ASC, av.`id` ASC");

        $byProduct = array();
        foreach ($products as $product) $byProduct[(int)$product['id']] = $product;
        $params = array();
        foreach ($attributeRows as $row) {
            $params[(int)$row['product_id']][] = array(
                'name' => (string)$row['attribute_title'],
                'value' => (string)$row['value_title'],
            );
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<!DOCTYPE yml_catalog SYSTEM "shops.dtd">' . "\n"
            . '<yml_catalog date="' . date('Y-m-d H:i') . '">' . "\n<shop>\n"
            . '<name>' . h($siteName) . '</name>' . "\n"
            . '<company>' . h($siteName) . '</company>' . "\n"
            . '<url>' . h($rootUrl . '/') . '</url>' . "\n"
            . ($salesNotes !== '' ? '<sales_notes>' . h($salesNotes) . "</sales_notes>\n" : '')
            . '<currencies><currency id="' . h($code) . '" rate="1"/></currencies>' . "\n"
            . "<categories>\n";
        foreach ($categories as $category) {
            $parent = (int)$category['parent_id'];
            $xml .= '<category id="' . (int)$category['id'] . '"'
                . ($parent > 0 ? ' parentId="' . $parent . '"' : '') . '>'
                . h((string)$category['title']) . "</category>\n";
        }
        $xml .= "</categories>\n<offers>\n";

        foreach ($offers as $offer) {
            $product = isset($byProduct[(int)$offer['product_id']]) ? $byProduct[(int)$offer['product_id']] : null;
            if (!$product) continue;

            $name = (string)$product['title'];
            if (trim((string)$offer['variant_title']) !== '') {
                $name .= ' — ' . trim((string)$offer['variant_title']);
            }
            $description = trim((string)$product['description']);
            if ($description === '') $description = trim((string)$product['short_description']);
            $description = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($description, ENT_QUOTES, 'UTF-8'))));

            $image = trim((string)$offer['variant_image']);
            if ($image === '') $image = trim((string)$product['image']);
            $picture = $image !== '' ? ShopHelper::absoluteUrl(ShopHelper::imageUrl($image, false)) : '';
            $url = ShopHelper::absoluteUrl(ShopHelper::productUrl(array(
                'id' => (int)$product['id'],
                'clean_url_title' => (string)$product['clean_url_title'],
            )));

            $xml .= '<offer id="' . (int)$offer['id'] . '" group_id="' . (int)$product['id']
                . '" available="' . ((int)$offer['stock'] > 0 ? 'true' : 'false') . '">' . "\n"
                . '<url>' . h($url) . '</url>' . "\n"
                . '<price>' . number_format((float)$offer['price'], 2, '.', '') . '</price>' . "\n";
            if ((float)$offer['compare_price'] > (float)$offer['price']) {
                $xml .= '<oldprice>' . number_format((float)$offer['compare_price'], 2, '.', '') . '</oldprice>' . "\n";
            }
            $xml .= '<currencyId>' . h($code) . '</currencyId>' . "\n";
            if ((int)$product['category_id'] > 0) {
                $xml .= '<categoryId>' . (int)$product['category_id'] . '</categoryId>' . "\n";
            }
            if ($picture !== '') $xml .= '<picture>' . h($picture) . '</picture>' . "\n";
            $xml .= '<name>' . h($name) . '</name>' . "\n";
            if (trim((string)$offer['sku']) !== '') {
                $xml .= '<vendorCode>' . h((string)$offer['sku']) . '</vendorCode>' . "\n";
            }
            if ($description !== '') $xml .= '<description>' . h($description) . '</description>' . "\n";
            if (!empty($params[(int)$product['id']])) {
                foreach ($params[(int)$product['id']] as $param) {
                    $xml .= '<param name="' . h($param['name']) . '">' . h($param['value']) . "</param>\n";
                }
            }
            $xml .= "</offer>\n";
        }

        $xml .= "</offers>\n</shop>\n</yml_catalog>\n";
        return $xml;
    }

    private function renderCatalog($category, $categoryId, $pageTitle, $landing = null)
    {
        $currency = ShopHelper::activeCurrency();
        $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        $sort = isset($_GET['sort']) ? (string)$_GET['sort'] : 'default';
        $allowedSorts = array('default', 'price_asc', 'price_desc', 'new', 'title');
        if (!in_array($sort, $allowedSorts, true)) $sort = 'default';

        $page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
        $perPage = min(100, max(1, (int)ShopHelper::cfg('per_page', 12)));

        $priceMin = isset($_GET['price_min']) ? max(0, (float)$_GET['price_min']) : 0.0;
        $priceMax = isset($_GET['price_max']) ? max(0, (float)$_GET['price_max']) : 0.0;
        if ($priceMin > 0 && $priceMax > 0 && $priceMax < $priceMin) {
            $swap = $priceMin;
            $priceMin = $priceMax;
            $priceMax = $swap;
        }
        $inStock = !empty($_GET['in_stock']);

        $categoryIds = array();
        if ($landing) {
            foreach ($landing['categories'] as $landingCategory) {
                foreach (ShopHelper::categoryDescendantIds((int)$landingCategory['id']) as $id) {
                    $categoryIds[] = (int)$id;
                }
            }
            $categoryIds = array_values(array_unique($categoryIds));
        } elseif ($categoryId > 0) {
            $categoryIds = ShopHelper::categoryDescendantIds($categoryId);
        }

        // Attribute checkboxes: values from this catalogue branch, counts
        // respect the other active filters.
        $attributeGroups = $landing ? array() : ShopHelper::getCatalogAttributeGroups($categoryIds, array(
            'q' => $q,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'in_stock' => $inStock,
            'currency' => $currency['code'],
        ));
        $selectedByAttribute = array();
        $selectedAttributeValues = array();
        $postedAttributes = isset($_GET['attr']) && is_array($_GET['attr']) ? $_GET['attr'] : array();
        foreach ($attributeGroups as $attributeId => $group) {
            $allowed = array();
            foreach ($group['values'] as $value) $allowed[(int)$value['id']] = true;
            $selected = array();
            if (isset($postedAttributes[$attributeId])) {
                foreach ((array)$postedAttributes[$attributeId] as $valueId) {
                    $valueId = (int)$valueId;
                    if ($valueId > 0 && isset($allowed[$valueId]) && !in_array($valueId, $selected, true)) {
                        $selected[] = $valueId;
                    }
                }
            }
            if (!$selected) continue;
            $selectedByAttribute[$attributeId] = $selected;
            foreach ($selected as $valueId) $selectedAttributeValues[] = $valueId;
        }
        foreach ($attributeGroups as $attributeId => &$group) {
            foreach ($group['values'] as &$value) {
                $value['checked'] = !empty($selectedByAttribute[$attributeId])
                    && in_array((int)$value['id'], $selectedByAttribute[$attributeId], true);
            }
            unset($value);
        }
        unset($group);

        $filters = array(
            'category_ids' => $categoryIds,
            'q' => $q,
            'page' => $page,
            'limit' => $perPage,
            'sort' => $sort,
            'currency' => $currency['code'],
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'in_stock' => $inStock,
        );
        if ($selectedAttributeValues) {
            $filters['attribute_value_ids'] = $selectedAttributeValues;
        }
        if ($landing && !empty($landing['attribute_value_ids'])) {
            $filters['attribute_value_ids'] = $landing['attribute_value_ids'];
        }
        $result = ShopHelper::getProducts($filters);
        $this->attachRatings($result['items']);
        $featuredProducts = array();
        if (!$landing && $categoryId === 0 && $q === '' && $page === 1
            && $priceMin <= 0 && $priceMax <= 0 && !$inStock && !$selectedAttributeValues) {
            $featuredResult = ShopHelper::getProducts(array(
                'featured' => 1,
                'limit' => 4,
                'currency' => $currency['code'],
            ));
            $this->attachRatings($featuredResult['items']);
            $featuredProducts = $featuredResult['items'];
        }

        if ($landing) {
            $baseUrl = ShopHelper::landingPath($landing);
        } elseif ($categoryId > 0) {
            $baseUrl = '/shop/category/' . $categoryId . '/';
        } else {
            $baseUrl = '/shop/';
        }
        $query = array();
        if ($q !== '') $query['q'] = $q;
        if ($sort !== 'default') $query['sort'] = $sort;
        if ($priceMin > 0) $query['price_min'] = $priceMin;
        if ($priceMax > 0) $query['price_max'] = $priceMax;
        if ($inStock) $query['in_stock'] = 1;
        if ($selectedByAttribute) $query['attr'] = $selectedByAttribute;
        if ($query) $baseUrl .= '?' . http_build_query($query);

        list($pagination, $currentPage) = pagination($result['total'], $perPage, $baseUrl);
        $this->Register['pages'] = $pagination;
        $this->Register['page'] = $currentPage;
        $this->Register['pagescnt'] = $result['pages'];
        $this->Register['totalitems'] = $result['total'];
        $this->prevPageUrl = $currentPage > 1
            ? $this->pageUrl($baseUrl, $currentPage - 1) : '';
        $this->nextPageUrl = $currentPage < $result['pages']
            ? $this->pageUrl($baseUrl, $currentPage + 1) : '';
        $this->addToPageMetaContext('page', $currentPage);

        $this->categories = $this->buildCategoriesHtml($categoryId);
        $this->page_title = h($pageTitle) . ' — ' . h(Config::read('title', 'shop'));
        if ($landing) {
            if (!empty($landing['meta_title'])) $this->page_title = h($landing['meta_title']);
            $this->addToPageMetaContext('landing_title', h($landing['title']));
            $description = trim(ShopHelper::descriptionText(!empty($landing['meta_description'])
                ? $landing['meta_description'] : $landing['description']));
            if ($description !== '') $this->page_meta_description = h($description);
            if (!empty($landing['meta_keywords'])) $this->page_meta_keywords = h($landing['meta_keywords']);
        } elseif ($category) {
            if (!empty($category['meta_title'])) $this->page_title = h($category['meta_title']);
            $this->addToPageMetaContext('category_title', h($category['title']));
            $description = trim(ShopHelper::descriptionText(!empty($category['meta_description'])
                ? $category['meta_description'] : $category['description']));
            if ($description !== '') $this->page_meta_description = h($description);
            if (!empty($category['meta_keywords'])) $this->page_meta_keywords = h($category['meta_keywords']);
        }
        if ($category && !empty($category['image'])) {
            $this->ogImageUrl = $this->absoluteUrl(ShopHelper::imageUrl($category['image'], false));
        }

        $sortOptions = $this->buildSortOptions($categoryId, $q, $sort, $landing, array_filter(array(
            'price_min' => $priceMin > 0 ? $priceMin : null,
            'price_max' => $priceMax > 0 ? $priceMax : null,
            'in_stock' => $inStock ? 1 : null,
            'attr' => $selectedByAttribute ? $selectedByAttribute : null,
        ), function ($value) { return $value !== null; }));
        $breadcrumbs = $landing
            ? $this->buildLandingBreadcrumbs($landing)
            : $this->buildCatalogBreadcrumbs($category);
        $landingPages = (!$landing && $categoryId > 0)
            ? ShopHelper::getLandingPagesForCategory($categoryId, true)
            : array();
        $filterGroups = $this->buildLandingFilterGroups($landing);
        $searchPath = $landing
            ? ShopHelper::landingPath($landing)
            : ($categoryId > 0 ? '/shop/category/' . $categoryId . '/' : '/shop/');
        $listUser = ShopHelper::currentUser();
        $totalItems = (int)$result['total'];
        $countMod10 = $totalItems % 10;
        $countMod100 = $totalItems % 100;
        if ($countMod10 === 1 && $countMod100 !== 11) {
            $countWord = 'товар';
        } elseif ($countMod10 >= 2 && $countMod10 <= 4 && ($countMod100 < 12 || $countMod100 > 14)) {
            $countWord = 'товара';
        } else {
            $countWord = 'товаров';
        }

        $source = $this->render('list.html', array(
            'products' => $result['items'],
            'recently_viewed' => ShopHelper::getRecentlyViewed(),
            'featured_products' => $featuredProducts,
            'total' => $result['total'],
            'products_count_label' => $totalItems . ' ' . $countWord,
            'shop_pagination' => $pagination,
            'sort_options' => $sortOptions,
            'search_query' => $q,
            'filter_price_min' => $priceMin > 0 ? rtrim(rtrim(number_format($priceMin, 2, '.', ''), '0'), '.') : '',
            'filter_price_max' => $priceMax > 0 ? rtrim(rtrim(number_format($priceMax, 2, '.', ''), '0'), '.') : '',
            'filter_in_stock' => $inStock,
            'filter_active' => $priceMin > 0 || $priceMax > 0 || $inStock || $selectedAttributeValues,
            'filter_reset_url' => get_url($searchPath),
            'attribute_filter_groups' => $attributeGroups,
            'category' => $category,
            'category_id' => $categoryId,
            'landing' => $landing,
            'landing_filter_groups' => $filterGroups,
            'landing_pages' => $landingPages,
            'categories_html' => $this->categories,
            'breadcrumbs' => $breadcrumbs,
            'currency' => $currency,
            'shop_url' => get_url('/shop/'),
            'cart_url' => get_url('/shop/cart/'),
            'favorites_url' => get_url('/shop/favorites/'),
            'search_action' => get_url($searchPath),
            'favorite_action' => get_url('/shop/add_to_favorites/'),
            'csrf_token' => ShopHelper::csrfToken(),
            'is_logged_in' => (int)$listUser['id'] > 0,
            'login_url' => get_url('/users/login_form/'),
            'return_url' => $baseUrl,
            'flash' => ShopHelper::getFlash(),
            'empty_text' => $landing ? 'По выбранным свойствам товары не найдены.' : 'Товары не найдены.',
        ));

        return $this->_view($source);
    }

    public function view($id = null)
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $id = $this->getEntryId($id);
        if ($id < 1) $this->Parser->showHttpError();

        $product = ShopHelper::getProduct($id, true);
        if (!$product) $this->Parser->showHttpError();

        $gallery = ShopHelper::getProductImages($product['id'], true);
        if (empty($product['image_url']) && !empty($gallery)) {
            $product['image_url'] = $gallery[0]['full_url'];
            array_shift($gallery);
        }

        $currency = ShopHelper::activeCurrency();
        $variants = ShopHelper::getProductVariants($product['id'], $currency['code']);
        $firstAvailable = true;
        foreach ($variants as &$variant) {
            $variant['checked'] = ($firstAvailable && !empty($variant['available'])) ? 'checked="checked"' : '';
            $variant['disabled'] = empty($variant['available']) ? 'disabled="disabled"' : '';
            if (!empty($variant['available'])) $firstAvailable = false;
        }
        unset($variant);
        $attributes = ShopHelper::getProductAttributeGroups($product['id']);
        $stockTotal = 0;
        $inStock = false;
        $initialVariant = null;
        foreach ($variants as $variant) {
            $stockTotal += (int)$variant['stock'];
            if (!empty($variant['available'])) {
                $inStock = true;
                if ($initialVariant === null) $initialVariant = $variant;
            }
        }
        $productSku = '';
        foreach ($variants as $variant) {
            if ((string)$variant['sku'] !== '') {
                $productSku = (string)$variant['sku'];
                break;
            }
        }
        $initialPrice = $initialVariant !== null ? $initialVariant : null;
        $initialPriceFormatted = $initialPrice !== null
            ? $initialPrice['price_formatted'] : $product['price_from_formatted'];
        $initialCompareFormatted = $initialPrice !== null
            ? $initialPrice['compare_price_formatted'] : $product['price_from_compare_formatted'];
        $initialDiscount = $initialPrice !== null
            ? (int)$initialPrice['discount_percent'] : (int)$product['price_discount_percent'];
        $initialStock = $initialPrice !== null ? (int)$initialPrice['stock'] : $stockTotal;

        $this->isProductPage = true;
        $this->ogImageUrl = !empty($product['image_url'])
            ? $this->absoluteUrl($product['image_url']) : '';
        $reviews = ShopHelper::getProductReviews($product['id'], true);
        $this->productRating = ShopHelper::productRating($product['id']);
        $this->productStructuredData = $this->buildProductStructuredData($product, $variants, $currency, $gallery);
        ShopHelper::recordProductView($product['id']);
        ShopHelper::recordFunnelEvent('product_view', array(
            'product_id' => (int)$product['id'],
            'user_id' => (int)ShopHelper::currentUser()['id'],
        ));

        $relatedProducts = (int)ShopHelper::cfg('related_enabled', 1) === 1
            ? ShopHelper::relatedProducts($product['id'], 4) : array();
        $this->attachRatings($relatedProducts);
        $similarProducts = (int)ShopHelper::cfg('similar_enabled', 1) === 1
            ? ShopHelper::similarProducts($product, 4) : array();
        $this->attachRatings($similarProducts);
        $recentlyViewed = ShopHelper::getRecentlyViewed($product['id'], 4);
        $this->attachRatings($recentlyViewed);

        $this->DB->query("UPDATE `" . ShopHelper::table('products') . "`
            SET `views` = `views` + 1 WHERE `id` = " . (int)$product['id']);

        $this->page_title = !empty($product['meta_title'])
            ? h($product['meta_title'])
            : h($product['title']) . ' — ' . h(Config::read('title', 'shop'));
        $this->addToPageMetaContext('entity_title', h($product['title']));
        if (!empty($product['meta_description'])) {
            $this->page_meta_description = h($product['meta_description']);
        } else {
            $this->page_meta_description = h(mb_substr(strip_tags((string)$product['short_description']), 0, 300));
        }
        if (!empty($product['meta_keywords'])) $this->page_meta_keywords = h($product['meta_keywords']);

        $this->categories = $this->buildCategoriesHtml($product['category_id']);
        $breadcrumbs = $this->buildProductBreadcrumbs($product);

        $user = ShopHelper::currentUser();
        $userId = (int)$user['id'];
        $isFavorite = $userId > 0 && ShopHelper::isFavorite($userId, $product['id']);

        $source = $this->render('product.html', array(
            'product' => $product,
            'gallery' => $gallery,
            'variants' => $variants,
            'attributes' => $attributes,
            'stock_total' => $stockTotal,
            'in_stock' => $inStock,
            'product_sku' => $productSku,
            'initial_price_formatted' => $initialPriceFormatted,
            'initial_compare_formatted' => $initialCompareFormatted,
            'initial_discount_percent' => $initialDiscount,
            'initial_stock' => $initialStock,
            'currency' => $currency,
            'categories_html' => $this->categories,
            'breadcrumbs' => $breadcrumbs,
            'form_action' => get_url('/shop/add_to_cart/'),
            'return_url' => $product['url'],
            'csrf_token' => ShopHelper::csrfToken(),
            'flash' => ShopHelper::getFlash(),
            'shop_url' => get_url('/shop/'),
            'cart_url' => get_url('/shop/cart/'),
            'favorites_url' => get_url('/shop/favorites/'),
            'is_logged_in' => $userId > 0,
            'is_favorite' => $isFavorite,
            'favorite_action' => get_url($isFavorite
                ? '/shop/remove_from_favorites/' : '/shop/add_to_favorites/'),
            'login_url' => get_url('/users/login_form/'),
            'reviews' => $reviews,
            'rating' => $this->productRating,
            'rating_stars' => $this->productRating['count'] > 0
                ? str_repeat('★', max(1, (int)round($this->productRating['avg']))) : '',
            'rating_avg_formatted' => $this->productRating['count'] > 0
                ? number_format($this->productRating['avg'], 1, ',', '') : '',
            'reviews_enabled' => (int)ShopHelper::cfg('reviews_enabled', 1) === 1,
            'review_action' => get_url('/shop/add_review/'),
            'review_helpful_action' => get_url('/shop/review_helpful/'),
            'review_photos_enabled' => (int)ShopHelper::cfg('review_photos', 1) === 1,
            'stock_notify_action' => get_url('/shop/notify_stock/'),
            'one_click_action' => get_url('/shop/one_click/'),
            'can_notify_stock' => !$inStock,
            'user_name' => $user['name'],
            'user_email' => $user['email'],
            'user_phone' => $user['phone'],
            'similar_products' => $similarProducts,
            'related_products' => $relatedProducts,
            'recently_viewed' => $recentlyViewed,
        ));

        return $this->_view($source);
    }

    /* ---------------------------------------------------------------------
     * Cart
     * ------------------------------------------------------------------ */

    public function cart()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $currency = ShopHelper::activeCurrency();
        $items = ShopHelper::cartItems($currency['code']);
        $totals = ShopHelper::cartTotals($items);

        $source = $this->render('cart.html', array(
            'items' => $items,
            'totals' => $totals,
            'free_delivery_hint' => ShopHelper::freeDeliveryHint($totals['subtotal'], $currency['code']),
            'min_order_hint' => ShopHelper::minOrderHint($totals['subtotal'], $currency['code']),
            'currency' => $currency,
            'update_action' => get_url('/shop/update_cart/'),
            'remove_action' => get_url('/shop/remove_from_cart/'),
            'apply_promo_action' => get_url('/shop/apply_promo/'),
            'remove_promo_action' => get_url('/shop/remove_promo/'),
            'checkout_url' => get_url('/shop/checkout/'),
            'shop_url' => get_url('/shop/'),
            'cart_url' => get_url('/shop/cart/'),
            'csrf_token' => ShopHelper::csrfToken(),
            'flash' => ShopHelper::getFlash(),
            'breadcrumbs' => $this->buildSimpleBreadcrumbs('Корзина'),
        ));

        return $this->_view($source);
    }

    public function apply_promo()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/cart/');
        }
        $target = (isset($_POST['return']) && $_POST['return'] === 'checkout')
            ? '/shop/checkout/' : '/shop/cart/';
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            redirect($target);
        }
        if (!ShopHelper::rateLimit('apply_promo', 20, 600)) {
            ShopHelper::flash('error', 'Слишком много попыток ввода промокода. Попробуйте позже.');
            redirect($target);
        }

        $code = ShopHelper::promoNormalize(isset($_POST['promocode']) ? $_POST['promocode'] : '');
        if ($code === '') {
            ShopHelper::clearPromoCode();
            ShopHelper::flash('error', 'Введите промокод.');
            redirect($target);
        }

        $currency = ShopHelper::activeCurrency();
        $items = ShopHelper::cartItems($currency['code']);
        $totals = ShopHelper::cartTotals($items, $currency['code']);
        $check = ShopHelper::promoCheck($code, $totals['subtotal'], $currency['code'], false, '', 0, $items);
        if (!$check['valid']) {
            ShopHelper::clearPromoCode();
            ShopHelper::flash('error', $check['error']);
            redirect($target);
        }

        ShopHelper::setPromoCode($code);
        ShopHelper::flash('success', 'Промокод ' . $code . ' применён: скидка '
            . ShopHelper::formatPrice($check['discount'], $currency['code']) . '.');
        redirect($target);
    }

    public function remove_promo()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/cart/');
        }
        $target = (isset($_POST['return']) && $_POST['return'] === 'checkout')
            ? '/shop/checkout/' : '/shop/cart/';
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            redirect($target);
        }
        ShopHelper::clearPromoCode();
        ShopHelper::flash('success', 'Промокод удалён.');
        redirect($target);
    }

    public function add_to_cart()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/cart/');
        }

        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            $this->redirectBack();
        }

        $variantId = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
        $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
        $result = ShopHelper::addToCart($variantId, $qty);
        ShopHelper::flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirectBack();
    }

    public function one_click()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/');
        }
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            $this->redirectBack('/shop/');
        }
        if (!ShopHelper::rateLimit('one_click', 10, 3600)) {
            ShopHelper::flash('error', 'Слишком много заявок. Попробуйте через час.');
            $this->redirectBack('/shop/');
        }

        $name = trim((string)(isset($_POST['oneclick_name']) ? $_POST['oneclick_name'] : ''));
        $phone = trim((string)(isset($_POST['oneclick_phone']) ? $_POST['oneclick_phone'] : ''));
        if ($name === '') {
            ShopHelper::flash('error', 'Укажите имя.');
            $this->redirectBack('/shop/');
        }
        if ($phone === '' || !ShopHelper::phoneValid($phone)) {
            ShopHelper::flash('error', 'Укажите корректный телефон.');
            $this->redirectBack('/shop/');
        }

        $variantId = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
        $qty = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;
        $result = ShopHelper::addToCart($variantId, $qty);
        if (!$result['ok']) {
            ShopHelper::flash('error', $result['message']);
            $this->redirectBack('/shop/');
        }

        $_SESSION['shop_oneclick'] = array(
            'name' => mb_substr($name, 0, 255),
            'phone' => mb_substr($phone, 0, 32),
        );
        ShopHelper::flash('success', 'Товар добавлен. Проверьте контактные данные и подтвердите заказ.');
        redirect('/shop/checkout/');
    }

    public function update_cart()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/cart/');
        }
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            redirect('/shop/cart/');
        }
        ShopHelper::updateCart(isset($_POST['qty']) ? $_POST['qty'] : array());
        ShopHelper::flash('success', 'Корзина обновлена.');
        redirect('/shop/cart/');
    }

    public function remove_from_cart()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/cart/');
        }
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            redirect('/shop/cart/');
        }
        ShopHelper::removeFromCart(isset($_POST['variant_id']) ? $_POST['variant_id'] : 0);
        ShopHelper::flash('success', 'Товар удалён из корзины.');
        redirect('/shop/cart/');
    }

    /* ---------------------------------------------------------------------
     * Favorites
     * ------------------------------------------------------------------ */

    public function favorites()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $userId = $this->requireFavoriteUser();
        $result = ShopHelper::getFavorites($userId);

        $source = $this->render('favorites.html', array(
            'products' => $result['items'],
            'total' => $result['total'],
            'categories_html' => $this->buildCategoriesHtml(0),
            'breadcrumbs' => $this->buildSimpleBreadcrumbs('Избранное'),
            'remove_action' => get_url('/shop/remove_from_favorites/'),
            'csrf_token' => ShopHelper::csrfToken(),
            'flash' => ShopHelper::getFlash(),
            'shop_url' => get_url('/shop/'),
            'cart_url' => get_url('/shop/cart/'),
            'favorites_url' => get_url('/shop/favorites/'),
        ));

        $this->page_title = 'Избранное — ' . h(Config::read('title', 'shop'));
        return $this->_view($source);
    }

    public function add_to_favorites()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $this->handleFavoriteAction(true);
    }

    public function remove_from_favorites()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $this->handleFavoriteAction(false);
    }

    public function add_review()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/');
        }

        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $product = $productId > 0 ? ShopHelper::getProduct($productId, true) : false;
        if (!$product) {
            ShopHelper::flash('error', 'Товар не найден.');
            redirect('/shop/');
        }
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            $this->redirectBack($product['url']);
        }
        if ((int)ShopHelper::cfg('reviews_enabled', 1) !== 1) {
            ShopHelper::flash('error', 'Отзывы отключены.');
            $this->redirectBack($product['url']);
        }
        if (!ShopHelper::rateLimit('add_review', 10, 3600)) {
            ShopHelper::flash('error', 'Слишком много отзывов. Попробуйте позже.');
            $this->redirectBack($product['url']);
        }

        $user = ShopHelper::currentUser();
        $name = trim((string)(isset($_POST['name']) ? $_POST['name'] : ''));
        $email = trim((string)(isset($_POST['email']) ? $_POST['email'] : ''));
        if ($name === '' && $user['name'] !== '') $name = $user['name'];
        if ($email === '' && $user['email'] !== '') $email = $user['email'];

        // Pre-moderation queues can still be flooded; cap one session at five
        // reviews per hour. Failed submissions are not counted.
        $now = time();
        $reviewTimes = isset($_SESSION['shop_review_times']) && is_array($_SESSION['shop_review_times'])
            ? array_values(array_filter(array_map('intval', $_SESSION['shop_review_times']),
                function ($time) use ($now) { return $time > $now - 3600; }))
            : array();
        if (count($reviewTimes) >= 5) {
            ShopHelper::flash('error', 'Слишком много отзывов за час. Попробуйте позже.');
            $this->redirectBack($product['url']);
        }

        $saved = ShopHelper::addReview(array(
            'product_id' => $productId,
            'user_id' => (int)$user['id'],
            'name' => $name,
            'email' => $email,
            'rating' => isset($_POST['rating']) ? (int)$_POST['rating'] : 0,
            'text' => isset($_POST['text']) ? (string)$_POST['text'] : '',
            'photos' => $this->collectReviewPhotos(),
        ));

        if ($saved) {
            $reviewTimes[] = $now;
            $_SESSION['shop_review_times'] = $reviewTimes;
        }

        if (!$saved) {
            ShopHelper::flash('error', 'Заполните имя, e-mail, оценку и текст отзыва.');
        } elseif ((int)ShopHelper::cfg('reviews_moderate', 1) === 1) {
            ShopHelper::flash('success', 'Спасибо! Отзыв появится после проверки.');
        } else {
            ShopHelper::flash('success', 'Спасибо за отзыв!');
        }
        $this->redirectBack($product['url']);
    }

    public function review_helpful()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/');
        }

        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $product = $productId > 0 ? ShopHelper::getProduct($productId, true) : false;
        if (!$product) {
            ShopHelper::flash('error', 'Товар не найден.');
            redirect('/shop/');
        }
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            $this->redirectBack($product['url']);
        }

        $count = ShopHelper::markReviewHelpful(
            isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0,
            '',
            $productId
        );
        ShopHelper::flash($count === false ? 'error' : 'success',
            $count === false ? 'Не удалось сохранить голос.' : 'Спасибо, голос учтён.');
        $this->redirectBack($product['url']);
    }

    /**
     * Store up to three review photos when the administrator allows them.
     */
    private function collectReviewPhotos()
    {
        if ((int)ShopHelper::cfg('review_photos', 1) !== 1 || empty($_FILES['photos'])) return array();

        $photos = array();
        $names = isset($_FILES['photos']['name']) ? (array)$_FILES['photos']['name'] : array();
        $tmps = isset($_FILES['photos']['tmp_name']) ? (array)$_FILES['photos']['tmp_name'] : array();
        foreach ($names as $index => $name) {
            if (count($photos) >= 3) break;
            $tmp = isset($tmps[$index]) ? $tmps[$index] : '';
            if ($tmp === '' || !is_uploaded_file($tmp)) continue;
            $stored = ShopHelper::saveReviewPhoto($tmp);
            if ($stored !== '') $photos[] = $stored;
        }
        return $photos;
    }

    public function notify_stock()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/');
        }

        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $product = $productId > 0 ? ShopHelper::getProduct($productId, true) : false;
        if (!$product) {
            ShopHelper::flash('error', 'Товар не найден.');
            redirect('/shop/');
        }
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            $this->redirectBack($product['url']);
        }
        if (!ShopHelper::rateLimit('notify_stock', 10, 3600)) {
            ShopHelper::flash('error', 'Слишком много заявок. Попробуйте позже.');
            $this->redirectBack($product['url']);
        }

        $email = trim((string)(isset($_POST['email']) ? $_POST['email'] : ''));
        if ($email === '') $email = ShopHelper::currentUser()['email'];

        if (ShopHelper::addStockSubscription($productId, $email)) {
            ShopHelper::flash('success', 'Сообщим, когда товар снова появится в наличии.');
        } else {
            ShopHelper::flash('error', 'Укажите корректный e-mail.');
        }
        $this->redirectBack($product['url']);
    }

    private function handleFavoriteAction($add)
    {
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/');
        }

        $userId = $this->requireFavoriteUser();
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия истекла. Попробуйте ещё раз.');
            $this->redirectBack($add ? '/shop/' : '/shop/favorites/');
        }

        $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $product = $productId > 0 ? ShopHelper::getProduct($productId, true) : false;
        if (!$product) {
            ShopHelper::flash('error', 'Товар не найден.');
            $this->redirectBack('/shop/');
        }

        if ($add) {
            ShopHelper::addFavorite($userId, $productId);
            ShopHelper::flash('success', 'Товар добавлен в избранное.');
        } else {
            ShopHelper::removeFavorite($userId, $productId);
            ShopHelper::flash('success', 'Товар удалён из избранного.');
        }

        $this->redirectBack($add ? '/shop/' : '/shop/favorites/');
    }

    private function requireFavoriteUser()
    {
        $user = ShopHelper::currentUser();
        if (empty($user['id'])) {
            ShopHelper::flash('error', 'Войдите, чтобы пользоваться избранным.');
            redirect('/users/login_form/');
        }
        return (int)$user['id'];
    }

    /* ---------------------------------------------------------------------
     * Checkout
     * ------------------------------------------------------------------ */

    public function checkout()
    {
        $this->ACL->turn(array('shop', 'place_orders'));
        $user = ShopHelper::currentUser();
        $oneclick = isset($_SESSION['shop_oneclick']) && is_array($_SESSION['shop_oneclick'])
            ? $_SESSION['shop_oneclick'] : array();
        unset($_SESSION['shop_oneclick']);
        return $this->renderCheckout(array(
            'customer_name' => !empty($oneclick['name']) ? (string)$oneclick['name'] : $user['name'],
            'email' => $user['email'],
            'phone' => !empty($oneclick['phone']) ? (string)$oneclick['phone'] : $user['phone'],
            'address' => '',
            'comment' => '',
            'delivery_method' => '',
            'payment_method' => '',
        ), array());
    }

    public function place_order()
    {
        $this->ACL->turn(array('shop', 'place_orders'));
        if (empty($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            redirect('/shop/checkout/');
        }
        if (!ShopHelper::rateLimit('place_order', 10, 3600)) {
            ShopHelper::flash('error', 'Слишком много попыток оформления. Попробуйте через час.');
            redirect('/shop/checkout/');
        }
        $attempt = $_POST['csrf_token'] ?? '';
        $quote = is_string($attempt) && preg_match('/^[a-f0-9]{48}$/D', $attempt)
            ? ($_SESSION['shop_checkout'][$attempt] ?? null) : null;
        $user = ShopHelper::currentUser();
        if (!$quote || $quote['user_id'] !== (int)$user['id']) {
            ShopHelper::flash('error', 'Форма оформления устарела. Проверьте заказ и повторите попытку.');
            redirect('/shop/checkout/');
        }

        $old = array(
            'customer_name' => trim((string)(isset($_POST['customer_name']) ? $_POST['customer_name'] : '')),
            'email' => trim((string)(isset($_POST['email']) ? $_POST['email'] : '')),
            'phone' => trim((string)(isset($_POST['phone']) ? $_POST['phone'] : '')),
            'address' => trim((string)(isset($_POST['address']) ? $_POST['address'] : '')),
            'comment' => trim((string)(isset($_POST['comment']) ? $_POST['comment'] : '')),
            'delivery_method' => (string)(isset($_POST['delivery_method']) ? $_POST['delivery_method'] : ''),
            'payment_method' => (string)(isset($_POST['payment_method']) ? $_POST['payment_method'] : ''),
        );

        $errors = array();
        if ($old['customer_name'] === '') $errors[] = 'Укажите имя.';
        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Укажите корректный e-mail.';
        }
        if ($old['phone'] === '') {
            $errors[] = 'Укажите телефон.';
        } elseif (!ShopHelper::phoneValid($old['phone'])) {
            $errors[] = 'Телефон должен содержать от 7 до 15 цифр.';
        }

        try {
            ShopHelper::ensurePromoTables();
            ShopHelper::ensureOrderRequestsTable();
            ShopHelper::ensureOrderStatusHistoryTable();
            ShopHelper::ensureInventoryTables();
            ShopHelper::ensureOrderBusinessColumns();
            if (ShopHelper::loyaltyEnabled()) ShopHelper::ensureLoyaltyTables();
            $existing = ShopHelper::orderForAttempt($attempt);
        } catch (Throwable $e) {
            error_log('Shop checkout storage unavailable: ' . $e->getMessage());
            return $this->renderCheckout($old, array('Не удалось оформить заказ. Попробуйте позже.'), $attempt);
        }
        if ($existing) $this->finishCheckout($existing, $attempt, false);

        $currency = ShopHelper::activeCurrency();
        $deliveryMethods = ShopHelper::deliveryMethods($currency['code']);
        $paymentMethods = ShopHelper::paymentMethods();
        if (!isset($deliveryMethods[$old['delivery_method']])) {
            $errors[] = 'Выберите способ доставки.';
        }
        if (!isset($paymentMethods[$old['payment_method']])) {
            $errors[] = 'Выберите способ оплаты.';
        }
        $old['delivery_method'] = isset($deliveryMethods[$old['delivery_method']])
            ? $old['delivery_method'] : key($deliveryMethods);
        $old['payment_method'] = isset($paymentMethods[$old['payment_method']])
            ? $old['payment_method'] : key($paymentMethods);

        if ($old['delivery_method'] === 'courier' && $old['address'] === '') {
            $errors[] = 'Укажите адрес доставки.';
        }
        if (empty($_POST['agree'])) {
            $errors[] = 'Подтвердите согласие с условиями заказа.';
        }

        if (!empty($errors)) {
            return $this->renderCheckout($old, $errors);
        }

        $items = ShopHelper::cartItems($currency['code'], false);
        $totals = ShopHelper::cartTotals($items, $currency['code']);
        $subtotal = $totals['subtotal'];
        $deliveryMethods = ShopHelper::deliveryMethods($currency['code'], $subtotal);
        $deliveryPrice = $deliveryMethods[$old['delivery_method']]['price'];
        $promoCode = $totals['promo_code'];
        $discount = $totals['discount'];
        $loyaltyEmail = ShopHelper::loyaltyEmail($old['email'], (int)$user['id']);
        $loyaltyDiscount = ShopHelper::loyaltyTierDiscount($loyaltyEmail, $subtotal, (int)$user['id']);
        $bonusMax = ShopHelper::loyaltyMaxBonus($loyaltyEmail, $subtotal, (int)$user['id']);
        $bonusMax = min($bonusMax, max(0, $subtotal - $discount - $loyaltyDiscount));
        $bonus = !empty($_POST['use_bonus']) ? $bonusMax : 0.0;
        if ($promoCode !== '' && $totals['promo_error'] !== '') {
            return $this->renderCheckout($old, array());
        }
        $shortfall = ShopHelper::minOrderShortfall($subtotal, $currency['code']);
        if ($shortfall > 0.005) {
            return $this->renderCheckout($old, array(ShopHelper::minOrderHint($subtotal, $currency['code'])));
        }
        $changes = array();
        foreach ($quote['items'] as $id => $previous) {
            if (!isset($items[$id])) {
                $changes[] = 'Позиция больше недоступна: ' . $previous['title'] . '.';
            } elseif ($previous['quantity'] !== $items[$id]['quantity'] || $previous['price'] !== $items[$id]['price']) {
                $changes[] = 'Цена или количество изменились: ' . $previous['title'] . '.';
            }
        }
        foreach (array_diff_key($items, $quote['items']) as $item) {
            $changes[] = 'В корзину добавлена позиция: ' . $item['product_title'] . '.';
        }
        if ($quote['currency'] !== $currency['code']) $changes[] = 'Изменилась валюта заказа.';
        if (($quote['delivery'][$old['delivery_method']] ?? null) !== $deliveryPrice) {
            $changes[] = 'Изменилась стоимость или доступность выбранной доставки.';
        }
        if ((string)($quote['promo_code'] ?? '') !== $promoCode
            || round((float)($quote['discount'] ?? 0), 2) !== round($discount, 2)) {
            $changes[] = 'Изменились условия промокода.';
        }
        if (round((float)($quote['loyalty_discount'] ?? 0), 2) !== round($loyaltyDiscount, 2)) {
            $changes[] = 'Изменилась скидка постоянного клиента.';
        }
        if (array_column($items, 'quantity', 'variant_id') != ShopHelper::getCart()) {
            $changes[] = 'Остатки изменились. Корзина обновлена.';
        }
        if ($changes) {
            $changes[] = 'Проверьте обновлённый заказ и подтвердите его ещё раз.';
            return $this->renderCheckout($old, $changes);
        }

        $subtotal = array_sum(array_column($items, 'total'));
        $total = max(0, $subtotal - $discount - $loyaltyDiscount - $bonus + $deliveryPrice);
        $referralCode = '';
        if (ShopHelper::loyaltyEnabled()) {
            $referralCode = isset($_SESSION['shop_ref']) ? (string)$_SESSION['shop_ref'] : '';
            ShopHelper::loyaltyAccount($loyaltyEmail, true, $referralCode, (int)$user['id']);
        }
        $now = date('Y-m-d H:i:s');
        $DB = ShopHelper::db();
        $variants = ShopHelper::table('variants');
        $products = ShopHelper::table('products');
        $prices = ShopHelper::table('variant_prices');
        $requests = ShopHelper::table('order_requests');
        $code = ShopHelper::esc($currency['code']);
        $change = null;
        ksort($items);
        try {
            $token = bin2hex(random_bytes(20));
            $DB->query('START TRANSACTION');
            // Claim the attempt before taking stock locks. The claim rolls back with the order.
            $DB->query("INSERT INTO `{$requests}` (`attempt`) VALUES ('{$attempt}')");
            foreach ($items as $item) {
                $variantId = (int)$item['variant_id'];
                $qty = (int)$item['quantity'];
                $productId = (int)$item['product_id'];
                $rows = $DB->query("SELECT v.`stock`, v.`active` AS variant_active, p.`active` AS product_active, vp.`price`
                    FROM `{$variants}` v
                    JOIN `{$products}` p ON p.`id` = v.`product_id`
                    JOIN `{$prices}` vp ON vp.`variant_id` = v.`id` AND vp.`currency_code` = '{$code}'
                    WHERE v.`id` = {$variantId} AND p.`id` = {$productId} FOR UPDATE");
                $row = $rows[0] ?? null;
                if (!$row || !$row['variant_active'] || !$row['product_active']
                    || (int)$row['stock'] < $qty || (float)$row['price'] !== $item['price']) {
                    $change = 'Изменилась цена или доступность позиции: ' . $item['product_title'] . '. Проверьте заказ и подтвердите его ещё раз.';
                    throw new RuntimeException($change);
                }
            }

            if ($promoCode !== '') {
                $lockedPromo = ShopHelper::promoCheck($promoCode, $subtotal, $currency['code'], true,
                    $old['email'], (int)$user['id'], $items);
                if (!$lockedPromo['valid'] || abs($lockedPromo['discount'] - $discount) > 0.005) {
                    $change = 'Изменились условия промокода. Проверьте заказ и подтвердите его ещё раз.';
                    throw new RuntimeException($change);
                }
            }

            $orderId = (int)$DB->save('shop_orders', array(
                'user_id' => (int)$user['id'],
                'status' => 'new',
                'currency_code' => $currency['code'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'loyalty_discount' => $loyaltyDiscount,
                'bonus_spent' => $bonus,
                'bonus_earned' => 0,
                'loyalty_credited' => 0,
                'bonus_refunded' => 0,
                'referral_code' => ShopHelper::loyaltyEnabled() ? $referralCode : '',
                'promocode' => $promoCode,
                'delivery_price' => $deliveryPrice,
                'total' => $total,
                'customer_name' => mb_substr($old['customer_name'], 0, 255),
                'email' => mb_substr($old['email'], 0, 255),
                'phone' => mb_substr($old['phone'], 0, 64),
                'address' => $old['address'],
                'comment' => $old['comment'],
                'delivery_method' => $old['delivery_method'],
                'delivery_title' => $deliveryMethods[$old['delivery_method']]['title'],
                'payment_method' => $old['payment_method'],
                'payment_title' => $paymentMethods[$old['payment_method']]['title'],
                'access_token' => $token,
                'stock_released' => 0,
                'reserved_until' => ShopHelper::reservationDeadline($now),
                'created_at' => $now,
                'updated_at' => $now,
            ));

            if ($orderId < 1) throw new RuntimeException('Order ID was not generated');

            foreach ($items as $item) {
                if (ShopHelper::changeStock((int)$item['variant_id'], -(int)$item['quantity'], 'order',
                    $orderId, 0, 0, 'Оформление заказа') === false) {
                    throw new RuntimeException('Не удалось списать остаток товара.');
                }
            }
            if ($bonus > 0) {
                if (!ShopHelper::loyaltyAdd($loyaltyEmail, -$bonus, 'order_spend', $orderId,
                    'Списание бонусов')) {
                    throw new RuntimeException('Недостаточно бонусов.');
                }
            }

            if ($promoCode !== '') {
                $DB->query("UPDATE `" . ShopHelper::table('promocodes') . "`
                    SET `used_count` = `used_count` + 1
                    WHERE `code` = '" . ShopHelper::esc($promoCode) . "'");
            }

            foreach ($items as $item) {
                $DB->save('shop_order_items', array(
                    'order_id' => $orderId,
                    'product_id' => (int)$item['product_id'],
                    'variant_id' => (int)$item['variant_id'],
                    'product_title' => $item['product_title'],
                    'variant_title' => $item['variant_title'],
                    'sku' => $item['sku'],
                    'price' => (float)$item['price'],
                    'quantity' => (int)$item['quantity'],
                    'total' => (float)$item['total'],
                ));
            }
            $DB->query("UPDATE `{$requests}` SET `order_id` = {$orderId}, `customer_mail` = 'pending', `admin_mail` = 'pending' WHERE `attempt` = '{$attempt}'");
            ShopHelper::logOrderStatus($orderId, 'new', 'Заказ оформлен на сайте.', (int)$user['id'], (string)$user['name'], $now);
            $DB->query('COMMIT');
        } catch (Throwable $e) {
            try {
                $DB->query('ROLLBACK');
                $existing = ShopHelper::orderForAttempt($attempt);
            } catch (Throwable $lookupError) {
                error_log('Shop checkout recovery failed: ' . $lookupError->getMessage());
            }
            if ($existing) $this->finishCheckout($existing, $attempt, false);
            if ($change === null) error_log('Shop checkout failed: ' . $e->getMessage());
            return $this->renderCheckout($old, array($change ?? 'Не удалось оформить заказ. Попробуйте ещё раз.'),
                $change === null ? $attempt : null);
        }

        $this->finishCheckout(array('id' => $orderId, 'access_token' => $token), $attempt, true);
    }

    private function finishCheckout($order, $attempt, $created)
    {
        $quote = $_SESSION['shop_checkout'][$attempt];
        if (empty($quote['completed']) && array_map(function ($item) {
            return $item['quantity'];
        }, $quote['items']) == ShopHelper::getCart()) {
            ShopHelper::saveCart(array());
        }
        ShopHelper::clearPromoCode();
        unset($_SESSION['shop_ref']);
        $_SESSION['shop_checkout'][$attempt]['completed'] = true;
        $_SESSION['shop_last_order'] = array('id' => (int)$order['id'], 'token' => $order['access_token']);
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

        if ($created) {
            ShopHelper::recordFunnelEvent('order_created', array('order_id' => (int)$order['id']));
            try {
                $order = ShopHelper::getOrder($order['id']);
                if ($order) ShopHelper::sendOrderEmails($order, ShopHelper::getOrderItems($order['id'], $order['currency_code']));
            } catch (Throwable $e) {
                error_log('Shop order notification failed: ' . $e->getMessage());
            }
        }
        redirect('/shop/success/');
    }

    private function renderCheckout($old, $errors, $attempt = null)
    {
        $currency = ShopHelper::activeCurrency();
        header('Cache-Control: private, no-store');
        ShopHelper::recordFunnelEvent('checkout_start');
        $cart = ShopHelper::getCart();
        $items = ShopHelper::cartItems($currency['code']);
        if (empty($items)) {
            ShopHelper::flash('error', $cart || $errors ? 'Товары в корзине больше недоступны. Проверьте наличие в каталоге.' : 'Корзина пуста.');
            redirect('/shop/cart/');
        }

        $totals = ShopHelper::cartTotals($items, $currency['code']);
        $subtotal = $totals['subtotal'];
        $deliveryMethods = ShopHelper::deliveryMethods($currency['code'], $subtotal);
        $paymentMethods = ShopHelper::paymentMethods();
        $deliveryMethod = isset($deliveryMethods[$old['delivery_method']])
            ? $old['delivery_method'] : key($deliveryMethods);
        $paymentMethod = isset($paymentMethods[$old['payment_method']])
            ? $old['payment_method'] : key($paymentMethods);
        $promoCode = $totals['promo_code'];
        $discount = $totals['discount'];
        $user = ShopHelper::currentUser();
        $loyaltyEmail = ShopHelper::loyaltyEmail(isset($old['email']) ? $old['email'] : '', (int)$user['id']);
        $loyaltyDiscount = ShopHelper::loyaltyTierDiscount($loyaltyEmail, $subtotal, (int)$user['id']);
        $bonusMax = ShopHelper::loyaltyMaxBonus($loyaltyEmail, $subtotal, (int)$user['id']);
        $bonusMax = min($bonusMax, max(0, $subtotal - $discount - $loyaltyDiscount));
        $useBonus = !empty($_POST['use_bonus']) && $bonusMax > 0;
        $bonus = $useBonus ? $bonusMax : 0.0;
        $deliveryPrice = ShopHelper::deliveryPrice($deliveryMethod, $currency['code'], $subtotal);
        $total = max(0, $subtotal - $discount - $loyaltyDiscount - $bonus + $deliveryPrice);
        if ($totals['promo_error'] !== '') {
            $errors[] = $totals['promo_error'] . ' Измените или уберите промокод.';
        }

        if (ShopHelper::getCart() != $cart) {
            $errors[] = 'Остатки изменились. Проверьте количество и состав обновлённой корзины.';
        }
        $quoteItems = array();
        foreach ($items as $id => $item) {
            $quoteItems[$id] = array(
                'title' => $item['product_title'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
            );
        }
        $quote = array(
            'user_id' => (int)ShopHelper::currentUser()['id'],
            'currency' => $currency['code'],
            'items' => $quoteItems,
            'delivery' => array_column($deliveryMethods, 'price', 'code'),
            'promo_code' => $promoCode,
            'discount' => $discount,
            'loyalty_discount' => $loyaltyDiscount,
        );
        if ($attempt === null || ($_SESSION['shop_checkout'][$attempt] ?? null) !== $quote) {
            $attempt = bin2hex(random_bytes(24));
            $_SESSION['shop_checkout'][$attempt] = $quote;
            $_SESSION['shop_checkout'] = array_slice($_SESSION['shop_checkout'], -20, null, true);
        }

        $flash = ShopHelper::getFlash();
        $errorsHtml = '';
        if ($flash && $flash['type'] === 'error') $errors[] = $flash['message'];
        foreach ($errors as $error) {
            $errorsHtml .= '<div class="shop-alert shop-alert-error">' . h($error) . '</div>';
        }
        if ($flash && $flash['type'] === 'success') {
            $errorsHtml .= '<div class="shop-alert shop-alert-success">' . h($flash['message']) . '</div>';
        }

        $this->page_title = 'Оформление заказа — ' . h(Config::read('title', 'shop'));
        $source = $this->render('checkout.html', array(
            'items' => $items,
            'currency' => $currency,
            'subtotal_raw' => $subtotal,
            'subtotal_formatted' => ShopHelper::formatPrice($subtotal, $currency['code']),
            'promo_code' => $promoCode,
            'discount_raw' => $discount,
            'discount_formatted' => ShopHelper::formatPrice($discount, $currency['code']),
            'loyalty_discount_raw' => $loyaltyDiscount,
            'loyalty_discount_formatted' => ShopHelper::formatPrice($loyaltyDiscount, $currency['code']),
            'loyalty_balance_formatted' => ShopHelper::formatPrice(ShopHelper::loyaltyBalance($loyaltyEmail, (int)$user['id']), $currency['code']),
            'bonus_raw' => $bonus,
            'bonus_max_raw' => $bonusMax,
            'bonus_max_formatted' => ShopHelper::formatPrice($bonusMax, $currency['code']),
            'bonus_formatted' => ShopHelper::formatPrice($bonus, $currency['code']),
            'use_bonus' => $useBonus,
            'delivery_price_formatted' => ShopHelper::formatPrice($deliveryPrice, $currency['code']),
            'total_formatted' => ShopHelper::formatPrice($total, $currency['code']),
            'free_delivery_hint' => ShopHelper::freeDeliveryHint($subtotal, $currency['code']),
            'min_order_hint' => ShopHelper::minOrderHint($subtotal, $currency['code']),
            'apply_promo_action' => get_url('/shop/apply_promo/'),
            'remove_promo_action' => get_url('/shop/remove_promo/'),
            'delivery_method' => $deliveryMethod,
            'payment_method' => $paymentMethod,
            'delivery_methods' => $deliveryMethods,
            'payment_methods' => $paymentMethods,
            'old' => $old,
            'errors_html' => $errorsHtml,
            'form_action' => get_url('/shop/place_order/'),
            'csrf_token' => $attempt,
            'promo_csrf_token' => ShopHelper::csrfToken(),
            'cart_url' => get_url('/shop/cart/'),
            'shop_url' => get_url('/shop/'),
            'breadcrumbs' => $this->buildSimpleBreadcrumbs('Оформление заказа'),
        ));

        return $this->_view($source);
    }

    public function success()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        if (empty($_SESSION['shop_last_order']['id'])) redirect('/shop/');
        $orderId = (int)$_SESSION['shop_last_order']['id'];
        $order = ShopHelper::getOrder($orderId);
        if (!$order || !hash_equals($order['access_token'], (string)($_SESSION['shop_last_order']['token'] ?? ''))) redirect('/shop/');
        $items = ShopHelper::getOrderItems($orderId, $order['currency_code']);

        $this->page_title = 'Заказ оформлен — ' . h(Config::read('title', 'shop'));
        $source = $this->render('success.html', array(
            'order' => $order,
            'items' => $items,
            'order_url' => get_url('/shop/order/' . $orderId . '/' . $order['access_token'] . '/'),
            'shop_url' => get_url('/shop/'),
            'orders_url' => get_url('/shop/orders/'),
            'breadcrumbs' => $this->buildSimpleBreadcrumbs('Заказ оформлен'),
        ));
        return $this->_view($source);
    }

    public function orders()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $user = ShopHelper::currentUser();
        $orders = empty($user['id']) ? array() : ShopHelper::getUserOrders($user['id']);
        $this->page_title = 'Мои заказы — ' . h(Config::read('title', 'shop'));
        $source = $this->render('orders.html', array(
            'orders' => $orders,
            'flash' => ShopHelper::getFlash(),
            'lookup_action' => get_url('/shop/lookup_order/'),
            'lookup_csrf_token' => ShopHelper::csrfToken(),
            'shop_url' => get_url('/shop/'),
            'breadcrumbs' => $this->buildSimpleBreadcrumbs('Мои заказы'),
        ));
        return $this->_view($source);
    }

    /**
     * E-mail links expire after 30 days, so guests can reopen an order with the
     * number from the letter and the address they used at checkout.
     */
    public function lookup_order()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        header('Cache-Control: private, no-store');
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия устарела. Повторите попытку.');
            redirect('/shop/orders/');
        }

        $now = time();
        $attempts = isset($_SESSION['shop_order_lookup']) ? (array)$_SESSION['shop_order_lookup'] : array();
        if (empty($attempts['until']) || (int)$attempts['until'] <= $now) {
            $attempts = array('count' => 0, 'until' => $now + 600);
        }
        if ((int)$attempts['count'] >= 5) {
            ShopHelper::flash('error', 'Слишком много попыток. Повторите через 10 минут.');
            redirect('/shop/orders/');
        }

        $order = ShopHelper::orderByNumberAndEmail(
            isset($_POST['number']) ? $_POST['number'] : '',
            isset($_POST['email']) ? $_POST['email'] : ''
        );
        if (!$order) {
            $attempts['count'] = (int)$attempts['count'] + 1;
            $_SESSION['shop_order_lookup'] = $attempts;
            ShopHelper::flash('error', 'Заказ не найден. Проверьте номер и e-mail.');
            redirect('/shop/orders/');
        }

        unset($_SESSION['shop_order_lookup']);
        $_SESSION['shop_last_order'] = array('id' => (int)$order['id'], 'token' => $order['access_token']);
        redirect('/shop/order/' . (int)$order['id'] . '/');
    }

    public function order($id = null, $token = null)
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $id = (int)$id;
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        $order = $id > 0 ? ShopHelper::getOrder($id) : false;
        if (!$order) $this->Parser->showHttpError();
        if (!$this->canViewOrder($order, (string)$token)) $this->Parser->showHttpError();
        $orderToken = ShopHelper::orderTokenValid($order, (string)$token) ? (string)$token : '';

        $items = ShopHelper::getOrderItems($id, $order['currency_code']);
        $this->page_title = 'Заказ №' . $order['number'] . ' — ' . h(Config::read('title', 'shop'));
        $source = $this->render('order.html', array(
            'order' => $order,
            'items' => $items,
            'history' => ShopHelper::getOrderStatusHistory($id),
            'repeat_action' => get_url('/shop/repeat_order/'),
            'cancel_action' => get_url('/shop/cancel_order/'),
            'cancel_allowed' => ShopHelper::customerCanCancel($order),
            'flash' => ShopHelper::getFlash(),
            'order_token' => $orderToken,
            'csrf_token' => ShopHelper::csrfToken(),
            'shop_url' => get_url('/shop/'),
            'orders_url' => get_url('/shop/orders/'),
            'breadcrumbs' => $this->buildSimpleBreadcrumbs('Заказ №' . $order['number']),
        ));
        return $this->_view($source);
    }

    /**
     * Copy the lines of an old order into the cart. addToCart() re-checks price,
     * availability and stock, so removed variants are reported, not ordered.
     */
    public function repeat_order()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия устарела. Повторите попытку.');
            redirect($id > 0 ? '/shop/order/' . $id . '/' : '/shop/');
        }

        $order = $id > 0 ? ShopHelper::getOrder($id) : false;
        if (!$order || !$this->canViewOrder($order, isset($_POST['token']) ? (string)$_POST['token'] : '')) {
            $this->Parser->showHttpError();
        }

        $added = 0;
        $skipped = 0;
        foreach (ShopHelper::getOrderItems($order['id']) as $item) {
            $variantId = (int)$item['variant_id'];
            $result = ShopHelper::addToCart($variantId, (int)$item['quantity']);
            if ($variantId > 0 && !empty($result['ok'])) {
                $added++;
            } else {
                $skipped++;
            }
        }

        if ($added > 0) {
            ShopHelper::flash('success', $skipped > 0
                ? 'В корзину добавлено позиций: ' . $added . '. Недоступно: ' . $skipped . '.'
                : 'Товары из заказа добавлены в корзину.');
        } else {
            ShopHelper::flash('error', 'Товары из этого заказа сейчас недоступны.');
        }
        redirect('/shop/cart/');
    }

    /**
     * The customer cancels an unpaid order. Stock returns through
     * setOrderStatus(), the same path the admin panel and the expiry cron use.
     */
    public function cancel_order()
    {
        $this->ACL->turn(array('shop', 'view_catalog'));
        $id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
        $token = isset($_POST['token']) ? (string)$_POST['token'] : '';
        if (!ShopHelper::csrfCheck(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
            ShopHelper::flash('error', 'Сессия устарела. Повторите попытку.');
            redirect($id > 0 ? '/shop/order/' . $id . '/' : '/shop/');
        }

        $order = $id > 0 ? ShopHelper::getOrder($id) : false;
        if (!$order || !$this->canViewOrder($order, $token)) $this->Parser->showHttpError();

        $return = ShopHelper::orderTokenValid($order, $token)
            ? '/shop/order/' . $id . '/' . $token . '/' : '/shop/order/' . $id . '/';
        if (!ShopHelper::customerCanCancel($order)) {
            ShopHelper::flash('error', 'Заказ уже нельзя отменить. Свяжитесь с магазином.');
            redirect($return);
        }

        $ok = ShopHelper::setOrderStatus($id, 'cancelled', 'Отменён покупателем', 0, 'Покупатель');
        ShopHelper::flash($ok ? 'success' : 'error', $ok
            ? 'Заказ отменён. Если вы его оплатили, свяжитесь с магазином для возврата.'
            : 'Не удалось отменить заказ. Свяжитесь с магазином.');
        redirect($return);
    }

    /* ---------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------ */

    public function getEntryId($id)
    {
        if (is_numeric($id)) return (int)$id;
        $slug = (string)$id;
        $extension = (string)Config::read('hlu_extention');
        if ($extension !== '' && substr($slug, -strlen($extension)) === $extension) {
            $slug = substr($slug, 0, -strlen($extension));
        }
        $product = ShopHelper::getProduct($slug, true);
        return $product ? (int)$product['id'] : 0;
    }

    private function redirectBack($fallback = '/shop/cart/')
    {
        $return = isset($_POST['return']) ? (string)$_POST['return'] : '';
        if ($return === '' || strpos($return, '/shop/') !== 0
            || strpos($return, '//') !== false
            || strpos($return, '\\') !== false
            || strpos($return, "\r") !== false
            || strpos($return, "\n") !== false) {
            $return = $fallback;
        }
        redirect($return);
    }

    private function canViewOrder($order, $token = '')
    {
        $user = ShopHelper::currentUser();
        if (!empty($user['id']) && (int)$order['user_id'] === (int)$user['id']) return true;
        if (ShopHelper::orderTokenValid($order, (string)$token)) return true;
        if (!empty($_SESSION['shop_last_order'])) {
            $last = (array)$_SESSION['shop_last_order'];
            if ((int)(isset($last['id']) ? $last['id'] : 0) === (int)$order['id']
                && hash_equals((string)$order['access_token'], (string)(isset($last['token']) ? $last['token'] : ''))) {
                return true;
            }
        }
        return (bool)$this->ACL->turn(array('shop', 'manage_orders'), false);
    }

    private function buildCategoriesHtml($currentId = 0)
    {
        $tree = ShopHelper::categoryTree();
        $html = '<div class="shop-sidebar-title">Категории</div>';
        $html .= '<ul class="shop-cats shop-cats-all"><li><a href="' . h(get_url('/shop/')) . '">Все товары</a></li></ul>';
        $html .= ShopHelper::categoryTreeHtml($tree, $currentId);
        return $html;
    }

    private function buildSortOptions($categoryId, $q, $selected, $landing = null, $extra = array())
    {
        if ($landing) {
            $base = ShopHelper::landingPath($landing);
        } else {
            $base = $categoryId > 0 ? '/shop/category/' . $categoryId . '/' : '/shop/';
        }
        $options = array(
            'default' => 'По умолчанию',
            'price_asc' => 'Сначала дешёвые',
            'price_desc' => 'Сначала дорогие',
            'new' => 'Сначала новые',
            'title' => 'По названию',
        );
        $result = array();
        foreach ($options as $value => $title) {
            $query = array();
            if ($q !== '') $query['q'] = $q;
            foreach ((array)$extra as $key => $value) {
                if ($value !== null && $value !== '') $query[$key] = $value;
            }
            if ($value !== 'default') $query['sort'] = $value;
            $url = $base . ($query ? '?' . http_build_query($query) : '');
            $result[] = array(
                'value' => $value,
                'title' => $title,
                'url' => get_url($url),
                'selected' => $value === $selected,
            );
        }
        return $result;
    }

    private function buildCatalogBreadcrumbs($category)
    {
        $trail = array(
            array('title' => 'Главная', 'url' => get_url('/')),
            array('title' => 'Магазин', 'url' => get_url('/shop/')),
        );
        if ($category) {
            foreach (ShopHelper::categoryBreadcrumbs($category['id']) as $crumb) {
                $trail[] = array('title' => $crumb['title'], 'url' => $crumb['url']);
            }
        }
        return $this->renderBreadcrumbs($trail);
    }

    private function buildLandingBreadcrumbs($landing)
    {
        $trail = array(
            array('title' => 'Главная', 'url' => get_url('/')),
            array('title' => 'Магазин', 'url' => get_url('/shop/')),
        );
        foreach ($landing['categories'] as $category) {
            $trail[] = array('title' => $category['title'], 'url' => $category['url']);
        }
        $trail[] = array('title' => $landing['title'], 'url' => '');
        return $this->renderBreadcrumbs($trail);
    }

    private function buildLandingFilterGroups($landing)
    {
        if (!$landing || empty($landing['attribute_groups'])) return array();
        $result = array();
        foreach ($landing['attribute_groups'] as $group) {
            $titles = array();
            foreach ($group['values'] as $value) $titles[] = $value['title'];
            if (!$titles) continue;
            $result[] = array(
                'id' => (int)$group['id'],
                'title' => $group['title'],
                'value_titles' => implode(', ', $titles),
            );
        }
        return $result;
    }

    private function buildProductBreadcrumbs($product)
    {
        $trail = array(
            array('title' => 'Главная', 'url' => get_url('/')),
            array('title' => 'Магазин', 'url' => get_url('/shop/')),
        );
        if (!empty($product['category_id'])) {
            foreach (ShopHelper::categoryBreadcrumbs($product['category_id']) as $crumb) {
                $trail[] = array('title' => $crumb['title'], 'url' => $crumb['url']);
            }
        }
        $trail[] = array('title' => $product['title'], 'url' => '');
        return $this->renderBreadcrumbs($trail);
    }

    private function buildSimpleBreadcrumbs($title)
    {
        return $this->renderBreadcrumbs(array(
            array('title' => 'Главная', 'url' => get_url('/')),
            array('title' => 'Магазин', 'url' => get_url('/shop/')),
            array('title' => $title, 'url' => ''),
        ));
    }

    /* ---------------------------------------------------------------------
     * SEO helpers
     * ------------------------------------------------------------------ */

    private function renderBreadcrumbs(array $trail)
    {
        $this->breadcrumbData = $trail;
        $parts = array();
        foreach ($trail as $crumb) {
            $title = h($crumb['title']);
            $parts[] = empty($crumb['url'])
                ? '<span class="breadcrumbs__item"><span class="breadcrumbs__item-name">' . $title . '</span></span>'
                : '<span class="breadcrumbs__item"><a class="breadcrumbs__link" href="' . h($crumb['url']) . '">' . $title . '</a></span>';
        }
        return '<div class="shop-breadcrumbs breadcrumbs">'
            . implode('<span class="breadcrumbs__separator" aria-hidden="true">–</span>', $parts)
            . '</div>';
    }

    private function pageUrl($baseUrl, $page)
    {
        $baseUrl = (string)$baseUrl;
        $delimiter = strpos($baseUrl, '?') === false ? '?' : '&';
        return $this->absoluteUrl(get_url($baseUrl . $delimiter . 'page=' . (int)$page));
    }

    private function absoluteUrl($url)
    {
        $url = trim((string)$url);
        if ($url === '') return '';
        if (preg_match('#^https?://#i', $url)) return $url;

        $origin = $this->getCanonicalOrigin();
        if ($origin === '') return '';

        if ($url[0] !== '/') $url = '/' . $url;
        return $origin . $url;
    }

    private function buildProductStructuredData($product, $variants, $currency, $gallery)
    {
        if ((int)ShopHelper::cfg('structured_data', 1) !== 1) return '';

        $url = $this->absoluteUrl($product['url']);
        if ($url === '') return '';

        $images = array();
        if ($this->ogImageUrl !== '') $images[] = $this->ogImageUrl;
        foreach ($gallery as $image) {
            $full = $this->absoluteUrl($image['full_url']);
            if ($full !== '') $images[] = $full;
        }
        $images = array_values(array_unique($images));

        $description = trim(ShopHelper::descriptionText(
            !empty($product['meta_description'])
                ? $product['meta_description']
                : (!empty($product['short_description']) ? $product['short_description'] : $product['description'])
        ));

        $sku = '';
        $prices = array();
        $variantOffers = array();
        $available = false;
        foreach ($variants as $variant) {
            $price = (float)$variant['price'];
            if ($sku === '' && !empty($variant['sku'])) $sku = (string)$variant['sku'];
            if (!empty($variant['available'])) $available = true;
            if ($price <= 0) continue;
            $prices[] = $price;

            $variantData = array(
                '@type' => 'Product',
                'name' => (string)$product['title']
                    . (!empty($variant['title']) ? ' — ' . $variant['title'] : ''),
                'offers' => array(
                    '@type' => 'Offer',
                    'url' => $url,
                    'price' => number_format($price, 2, '.', ''),
                    'priceCurrency' => (string)$currency['code'],
                    'availability' => !empty($variant['available'])
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ),
            );
            if (!empty($variant['sku'])) $variantData['sku'] = (string)$variant['sku'];
            $variantOffers[] = $variantData;
        }

        $data = array(
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => (string)$product['title'],
            'url' => $url,
        );
        if ($description !== '') $data['description'] = $description;
        if ($sku !== '') $data['sku'] = $sku;
        if ($images) $data['image'] = $images;

        if ($prices) {
            $data['offers'] = array(
                '@type' => 'AggregateOffer',
                'url' => $url,
                'priceCurrency' => (string)$currency['code'],
                'lowPrice' => number_format(min($prices), 2, '.', ''),
                'highPrice' => number_format(max($prices), 2, '.', ''),
                'offerCount' => count($prices),
                'availability' => $available
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            );
        }

        if (count($variantOffers) > 1) {
            $data['hasVariant'] = $variantOffers;
        }

        if (!empty($this->productRating['count'])) {
            $data['aggregateRating'] = array(
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float)$this->productRating['avg'], 1, '.', ''),
                'reviewCount' => (int)$this->productRating['count'],
                'bestRating' => 5,
                'worstRating' => 1,
            );
        }

        return ShopHelper::jsonLdScript($data);
    }

    /**
     * Attach review stars to catalogue cards in one extra query.
     */
    private function attachRatings(array &$items)
    {
        if (!$items) return;

        $ratings = ShopHelper::productRatings(array_column($items, 'id'));
        foreach ($items as &$item) {
            $id = (int)$item['id'];
            $rating = isset($ratings[$id]) ? $ratings[$id] : array('avg' => 0.0, 'count' => 0);
            $item['rating_avg'] = $rating['avg'];
            $item['rating_avg_formatted'] = $rating['count'] > 0
                ? number_format($rating['avg'], 1, ',', '') : '';
            $item['rating_count'] = $rating['count'];
            $item['rating_stars'] = $rating['count'] > 0
                ? str_repeat('★', max(1, (int)round($rating['avg']))) : '';
        }
        unset($item);
    }

    private function buildBreadcrumbStructuredData()
    {
        if ((int)ShopHelper::cfg('structured_data', 1) !== 1) return '';

        $items = array();
        foreach ($this->breadcrumbData as $position => $crumb) {
            $item = array(
                '@type' => 'ListItem',
                'position' => $position + 1,
                'name' => (string)$crumb['title'],
            );
            $url = $this->absoluteUrl(isset($crumb['url']) ? $crumb['url'] : '');
            if ($url !== '') $item['item'] = $url;
            $items[] = $item;
        }
        if (count($items) < 2) return '';

        return ShopHelper::jsonLdScript(array(
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ));
    }
}

