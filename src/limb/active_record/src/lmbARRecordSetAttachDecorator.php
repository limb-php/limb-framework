<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\active_record\src;

use limb\core\src\lmbCollectionDecorator;
use limb\core\src\lmbSet;
use limb\core\src\lmbCollection;
use limb\core\src\lmbArrayHelper;
use limb\dbal\src\criteria\lmbSQLCriteria;
use limb\core\src\exception\lmbException;

/**
 * class lmbARRecordSetAttachDecorator. This class is a part of eager fetching functionality
 *
 * @package active_record
 * @version $Id$
 */
class lmbARRecordSetAttachDecorator extends lmbCollectionDecorator
{
    protected $base_object;
    protected $conn;
    protected $attach_relations = array();
    protected $prefix = "";
    protected $loaded_attaches = array();

    function __construct($record_set, $base_object, $conn = null, $attach_relations = array(), $prefix = "")
    {
        $this->base_object = $base_object;
        $this->conn = $conn;
        if (is_string($attach_relations))
            $attach_relations = array($attach_relations => array());
        $this->attach_relations = $attach_relations;
        $this->prefix = $prefix;

        parent::__construct($record_set);
    }

    function rewind(): void
    {
        foreach ($this->attach_relations as $relation_name => $params) {
            if (!in_array($relation_name, array_keys($this->loaded_attaches))) {
                $relation_type = $this->base_object->getRelationType($relation_name);
                $relation_info = $this->base_object->getRelationInfo($relation_name);

                $relation_class = $relation_info['class'];
                $relation_object = new $relation_class(null, $this->conn);

                switch ($relation_type) {
                    case lmbActiveRecord::HAS_ONE:
                    case lmbActiveRecord::MANY_BELONGS_TO:
                        $ids = lmbArrayHelper::getColumnValues($this->prefix . $relation_info['field'], $this->iterator);
                        if (!count($ids))
                            $this->loaded_attaches[$relation_name] = array();
                        else {
                            $attached_objects = lmbActiveRecord::findByIds($relation_class, $ids, $params, $this->conn);
                            $this->loaded_attaches[$relation_name] = lmbCollection::toFlatArray($attached_objects,
                                $key_field = $relation_object->getPrimaryKeyName(),
                                $export_each = false);
                        }
                        break;
                    case lmbActiveRecord::BELONGS_TO:
                        $ids = lmbArrayHelper::getColumnValues($this->prefix . $this->base_object->getPrimaryKeyName(), $this->iterator);

                        if (!count($ids))
                            $this->loaded_attaches[$relation_name] = array();
                        else {
                            $criteria = lmbSQLCriteria::in($relation_info['field'], $ids);
                            $params['criteria'] = isset($params['criteria']) ? $params['criteria']->addAnd($criteria) : $criteria;
                            $attached_objects = lmbActiveRecord::find($relation_class, $params, $this->conn);
                            $this->loaded_attaches[$relation_name] = lmbCollection::toFlatArray($attached_objects,
                                $key_field = $relation_info['field'],
                                $export_each = false);
                        }
                        break;
                    case lmbActiveRecord::HAS_MANY:
                        if (!isset($params['sort']))
                            $params['sort'] = $relation_object->getDefaultSortParams();

                        $params['sort'] = array($relation_info['field'] => 'ASC') + $params['sort'];
                        $this->_ensurePrimaryKeySort($params, $relation_object);

                        $query = lmbAROneToManyCollection::createFullARQueryForRelation($relation_info, $this->conn, $params);

                        $ids = lmbArrayHelper::getColumnValues($this->prefix . $this->base_object->getPrimaryKeyName(), $this->iterator);

                        $this->loaded_attaches[$relation_name] = array();

                        if (!count($ids))
                            break;

                        $query->addCriteria(lmbSQLCriteria::in($relation_info['field'], $ids));

                        $attached_objects = $query->fetch();

                        foreach ($attached_objects as $attached_object)
                            $this->loaded_attaches[$relation_name][$attached_object->get($relation_info['field'])][] = $attached_object;
                        break;
                    case lmbActiveRecord::HAS_MANY_TO_MANY:
                        if (!isset($params['sort']))
                            $params['sort'] = $relation_object->getDefaultSortParams();

                        $params['sort'] = array($relation_info['field'] => 'ASC') + $params['sort'];
                        $this->_ensurePrimaryKeySort($params, $relation_object);

                        $query = lmbARManyToManyCollection::createFullARQueryForRelation($relation_info, $this->conn, $params);
                        $query->addField($relation_info['table'] . '.' . $relation_info['field'], "link__id");

                        $ids = lmbArrayHelper::getColumnValues($this->prefix . $this->base_object->getPrimaryKeyName(), $this->iterator);

                        $this->loaded_attaches[$relation_name] = array();

                        if (!count($ids))
                            break;

                        $query->addCriteria(lmbSQLCriteria::in($relation_info['field'], $ids));

                        $attached_objects = $query->fetch();

                        foreach ($attached_objects as $attached_object)
                            $this->loaded_attaches[$relation_name][$attached_object->get("link__id")][] = $attached_object;
                        break;
                }
            }
        }

        parent::rewind();
    }

    protected function _ensurePrimaryKeySort(array &$params, $relation_object): void
    {
        $primary_key_name = $relation_object->getPrimaryKeyName();
        $suffix = '.' . $primary_key_name;

        foreach (array_keys($params['sort']) as $field) {
            if ($field === $primary_key_name || substr($field, -strlen($suffix)) === $suffix)
                return;
        }

        $params['sort'][$primary_key_name] = 'ASC';
    }

    function current()
    {
        $object = parent::current();

        $fields = new lmbSet();

        foreach ($this->attach_relations as $relation_name => $params) {
            $relation_type = $this->base_object->getRelationType($relation_name);
            $relation_info = $this->base_object->getRelationInfo($relation_name);

            switch ($relation_type) {
                case lmbActiveRecord::HAS_ONE:
                case lmbActiveRecord::MANY_BELONGS_TO:
                    if (isset($this->loaded_attaches[$relation_name][$object->get($this->prefix . $relation_info['field'])]))
                        $fields->set($this->prefix . $relation_name, $this->loaded_attaches[$relation_name][$object->get($this->prefix . $relation_info['field'])]);
                    break;
                case lmbActiveRecord::BELONGS_TO:
                    if (isset($this->loaded_attaches[$relation_name][$object->get($this->prefix . $this->base_object->getPrimaryKeyName())]))
                        $fields->set($this->prefix . $relation_name, $this->loaded_attaches[$relation_name][$object->get($this->prefix . $this->base_object->getPrimaryKeyName())]);
                    break;
                case lmbActiveRecord::HAS_MANY:
                case lmbActiveRecord::HAS_MANY_TO_MANY:
                    $collection = $this->base_object->createRelationCollection($relation_name);
                    $collection->setOwner($object);
                    if (isset($this->loaded_attaches[$relation_name][$object->get($this->prefix . $this->base_object->getPrimaryKeyName())]))
                        $collection->setDataset(new lmbCollection($this->loaded_attaches[$relation_name][$object->get($this->prefix . $this->base_object->getPrimaryKeyName())]));
                    else
                        $collection->setDataset(new lmbCollection());
                    $fields->set($this->prefix . $relation_name, $collection);
                    break;
            }
        }

        $object->loadFromRecord($fields);
        return $object;
    }

    function at($pos)
    {
        throw new lmbException('at() is not implemented in lmbARRecordSetAttachDecorator. Please consider using getArray() instead');
    }
}
