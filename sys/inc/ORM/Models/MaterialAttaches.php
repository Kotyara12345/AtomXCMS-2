<?php

/** Common queries and relations for editorial material attachments. */
#[\AllowDynamicProperties]
abstract class MaterialAttachesModel extends FpsModel
{
    protected $RelatedEntities = array(
        'user' => array(
            'model' => 'Users',
            'type' => 'has_one',
            'internalKey' => 'user_id',
        ),
    );

    public function getByEntity($entity)
    {
        return $this->getCollection(array('entity_id' => $entity->getId()));
    }

    public function getUserOveralFilesSize($userId)
    {
        $total = $this->getDbDriver()->select($this->Table, DB_ALL, array(
            'cond' => array('user_id' => $userId),
            'fields' => array('SUM(size) as size'),
        ));

        return (!empty($total[0]) && !empty($total[0]['size'])) ? $total[0]['size'] : 0;
    }
}
