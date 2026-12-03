<?php

/** Shared fields and content access for editorial custom fields. */
#[\AllowDynamicProperties]
class MaterialAddFieldsEntity extends FpsEntity
{
    protected $id;
    protected $type;
    protected $name;
    protected $label;
    protected $size;
    protected $params;
    protected $content;

    public function setContent($content) { $this->content = $content; }
    public function getContent() { $this->checkProperty('content'); return $this->content; }
}
