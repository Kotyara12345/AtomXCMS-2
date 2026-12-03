<?php

/**
 * Shared persistence for category entities used by editorial modules.
 */
#[\AllowDynamicProperties]
abstract class MaterialCategoriesEntity extends FpsEntity
{
    protected $id;
    protected $parent_id;
    protected $path;
    protected $announce;
    protected $title;
    protected $view_on_home;
    protected $no_access;

    abstract protected function tableName();

    public function save()
    {
        $params = array(
            'parent_id' => (int)$this->parent_id,
            'path' => (string)$this->path,
            'announce' => (string)$this->announce,
            'title' => (string)$this->title,
            'view_on_home' => (string)$this->view_on_home,
            'no_access' => (string)$this->no_access,
        );

        if ($this->id) {
            $params['id'] = (int)$this->id;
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
