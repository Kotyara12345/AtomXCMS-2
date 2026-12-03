<?php

#[\AllowDynamicProperties]
class FpsEntity
{
}

class MaterialCategoriesDbStub
{
    public $saved = array();
    public $deleted = array();

    public function save($table, $params)
    {
        $this->saved[] = array($table, $params);
        return 17;
    }

    public function delete($table, $where)
    {
        $this->deleted[] = array($table, $where);
    }
}

class Register implements ArrayAccess
{
    private static $instance;
    private $values = array();

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self;
        }
        return self::$instance;
    }

    public function offsetExists(mixed $offset): bool { return isset($this->values[$offset]); }
    public function offsetGet(mixed $offset): mixed { return $this->values[$offset]; }
    public function offsetSet(mixed $offset, mixed $value): void { $this->values[$offset] = $value; }
    public function offsetUnset(mixed $offset): void { unset($this->values[$offset]); }
}

require_once dirname(__DIR__) . '/sys/inc/ORM/Entities/NewsCategories.php';
require_once dirname(__DIR__) . '/sys/inc/ORM/Entities/StatCategories.php';

function material_category_entity_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function material_category_entity_set($entity, $property, $value)
{
    $reflection = new ReflectionProperty('MaterialCategoriesEntity', $property);
    $reflection->setAccessible(true);
    $reflection->setValue($entity, $value);
}

$db = new MaterialCategoriesDbStub();
$register = Register::getInstance();
$register['DB'] = $db;

$news = new NewsCategoriesEntity;
material_category_entity_set($news, 'id', 5);
material_category_entity_set($news, 'parent_id', 2);
material_category_entity_set($news, 'title', 'Новости');
$news->save();
material_category_entity_check($db->saved[0][0] === 'news_categories', 'News category must use the news table.');
material_category_entity_check($db->saved[0][1]['id'] === 5 && $db->saved[0][1]['parent_id'] === 2, 'News category fields were not persisted.');

$stat = new StatCategoriesEntity;
material_category_entity_set($stat, 'id', 8);
$stat->delete();
material_category_entity_check($db->deleted[0] === array('stat_categories', array('id' => 8)), 'Article category must use the article table.');

echo "Material category entity checks passed (3 assertions).\n";
