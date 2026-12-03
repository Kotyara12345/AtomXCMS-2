<?php

/** Shared relation setup for editorial custom-field models. */
#[\AllowDynamicProperties]
abstract class MaterialAddFieldsModel extends FpsModel
{
    protected $contentModel;
    protected $RelatedEntities = array();

    public function __construct()
    {
        $this->RelatedEntities = array(
            'content' => array(
                'model' => $this->contentModel,
                'type' => 'has_many',
                'foreignKey' => 'field_id',
            ),
        );
    }
}
