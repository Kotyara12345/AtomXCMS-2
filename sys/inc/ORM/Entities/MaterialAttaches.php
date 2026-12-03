<?php

/** Shared persistence and cleanup for editorial material attachments. */
#[\AllowDynamicProperties]
abstract class MaterialAttachesEntity extends FpsEntity
{
    protected $id;
    protected $entity_id;
    protected $user_id;
    protected $attach_number;
    protected $filename;
    protected $size;
    protected $date;
    protected $is_image;

    abstract protected function tableName();
    abstract protected function filesDirectory();

    public function save()
    {
        $params = array(
            'entity_id' => (int)$this->entity_id,
            'user_id' => (int)$this->user_id,
            'attach_number' => (int)$this->attach_number,
            'filename' => $this->filename,
            'size' => (int)$this->size,
            'date' => $this->date,
            'is_image' => !empty($this->is_image) ? '1' : new Expr("'0'"),
        );
        if ($this->id) $params['id'] = $this->id;
        $Register = Register::getInstance();
        return $Register['DB']->save($this->tableName(), $params);
    }

    public function delete()
    {
        $path = ROOT . '/sys/files/' . $this->filesDirectory() . '/' . $this->filename;
        if (file_exists($path)) unlink($path);
        $Register = Register::getInstance();
        $Register['DB']->delete($this->tableName(), array('id' => $this->id));
    }
}
