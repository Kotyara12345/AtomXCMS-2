<?php

#[\AllowDynamicProperties]
class FpsEntity {}
class MaterialAddContentDbStub {
    public $saved = array();
    public $deleted = array();
    public function save($table, $params) { $this->saved[] = array($table, $params); return 1; }
    public function delete($table, $where) { $this->deleted[] = array($table, $where); }
}
class Register implements ArrayAccess {
    private static $instance;
    private $values = array();
    public static function getInstance() { return self::$instance ?: self::$instance = new self; }
    public function offsetExists(mixed $offset): bool { return isset($this->values[$offset]); }
    public function offsetGet(mixed $offset): mixed { return $this->values[$offset]; }
    public function offsetSet(mixed $offset, mixed $value): void { $this->values[$offset] = $value; }
    public function offsetUnset(mixed $offset): void { unset($this->values[$offset]); }
}
require_once dirname(__DIR__) . '/sys/inc/ORM/Entities/NewsAddContent.php';
require_once dirname(__DIR__) . '/sys/inc/ORM/Entities/StatAddContent.php';
function material_add_content_check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
function material_add_content_set($entity, $property, $value) { $reflection = new ReflectionProperty('MaterialAddContentEntity', $property); $reflection->setAccessible(true); $reflection->setValue($entity, $value); }
$db = new MaterialAddContentDbStub();
Register::getInstance()['DB'] = $db;
$news = new NewsAddContentEntity;
material_add_content_set($news, 'id', 7); material_add_content_set($news, 'entity_id', 3); material_add_content_set($news, 'field_id', 4); material_add_content_set($news, 'content', 'Text');
$news->save();
material_add_content_check($db->saved[0] === array('news_add_content', array('entity_id' => 3, 'field_id' => 4, 'content' => 'Text', 'id' => 7)), 'News additional content was not persisted.');
$stat = new StatAddContentEntity; material_add_content_set($stat, 'id', 8); $stat->delete();
material_add_content_check($db->deleted[0] === array('stat_add_content', array('id' => 8)), 'Article additional content used the wrong table.');
echo "Material additional content checks passed (2 assertions).\n";
