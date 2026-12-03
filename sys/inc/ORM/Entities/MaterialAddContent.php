<?php

/** Shared persistence for additional fields of editorial materials. */
#[\AllowDynamicProperties]
abstract class MaterialAddContentEntity extends FpsEntity
{
    protected $id;
    protected $field_id;
    protected $entity_id;
    protected $content;

    abstract protected function tableName();

    public function save()
    {
        $params = array(
            'entity_id' => (int)$this->entity_id,
            'field_id' => (int)$this->field_id,
            'content' => $this->content,
        );
        if ($this->id) {
            $params['id'] = $this->id;
        }

        $Register = Register::getInstance();
        return $Register['DB']->save($this->tableName(), $params);
    }

    public function delete()
    {
        $Register = Register::getInstance();
        $Register['DB']->delete($this->tableName(), array('id' => $this->id));
    }
}
