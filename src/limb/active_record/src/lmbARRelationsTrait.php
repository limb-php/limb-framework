<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\active_record\src;

use limb\active_record\src\exception\lmbARException;
use limb\core\src\lmbString;

/**
 * Relation management, extracted from lmbActiveRecord.
 *
 * The protected definition arrays ($_has_one ... $_composed_of, $_relations,
 * $_single_object_relations) stay on lmbActiveRecord so that the legacy
 * direct-property relation-definition style keeps working. This trait holds the
 * behaviour: definition helpers, introspection, lazy loading, save pre/post,
 * cascade removal, and relation-aware import.
 */
trait lmbARRelationsTrait
{
    protected function _hasOne($relation_name, $info)
    {
        $this->_has_one[$relation_name] = $info;
    }

    protected function _hasMany($relation_name, $info)
    {
        $this->_has_many[$relation_name] = $info;
    }

    protected function _hasManyToMany($relation_name, $info)
    {
        $this->_has_many_to_many[$relation_name] = $info;
    }

    protected function _belongsTo($relation_name, $info)
    {
        $this->_belongs_to[$relation_name] = $info;
    }

    protected function _manyBelongsTo($relation_name, $info)
    {
        $this->_many_belongs_to[$relation_name] = $info;
    }

    protected function _composedOf($relation_name, $info)
    {
        $this->_composed_of[$relation_name] = $info;
    }

    /**
     *  Returns relation info array defined during class declaration
     *  $param string $relation
     * @return array|false
     */
    function getRelationInfo($relation)
    {
        if (isset($this->_relations[$relation]))
            return $this->_relations[$relation];

        return false;
    }

    function getRelationType($relation)
    {
        if (isset($this->_has_one[$relation]))
            return self::HAS_ONE;

        if (isset($this->_has_many[$relation]))
            return self::HAS_MANY;

        if (isset($this->_has_many_to_many[$relation]))
            return self::HAS_MANY_TO_MANY;

        if (isset($this->_belongs_to[$relation]))
            return self::BELONGS_TO;

        if (isset($this->_many_belongs_to[$relation]))
            return self::MANY_BELONGS_TO;
    }

    protected function _getAllRelations()
    {
        return array_merge(
            $this->_has_one,
            $this->_has_many,
            $this->_has_many_to_many,
            $this->_belongs_to,
            $this->_many_belongs_to,
            $this->_composed_of
        );
    }

    protected function _getSingleObjectRelations()
    {
        return array_merge(
            $this->_has_one,
            $this->_belongs_to,
            $this->_many_belongs_to,
            $this->_composed_of
        );
    }

    /**
     *  Returns all relations info for one-to-many
     * @return array
     */
    function getOneToManyRelationsInfo()
    {
        return $this->_has_many;
    }

    /**
     *  Returns all relations info for many-to-many
     * @return array
     */
    function getManyToManyRelationsInfo()
    {
        return $this->_has_many_to_many;
    }

    /**
     *  Returns all relations info for belongs-to
     * @return array
     */
    function getBelongsToRelationsInfo()
    {
        return $this->_belongs_to;
    }

    /**
     *  Returns all relations info for many-belongs-to
     * @return array
     */
    function getManyBelongsToRelationsInfo()
    {
        return $this->_many_belongs_to;
    }

    /**
     *  Returns all relations info for composed_of
     * @return array
     */
    function getComposedOfRelationsInfo()
    {
        return $this->_composed_of;
    }

    protected function _savePreRelations()
    {
        foreach ($this->_has_one as $property => $info)
            $this->_savePreRelationObject($property, $info, true);

        foreach ($this->_many_belongs_to as $property => $info)
            $this->_savePreRelationObject($property, $info, false);
    }

    protected function _savePreRelationObject($property, $info, $save_relation_obj = true)
    {
        if ($this->isDirtyProperty($info['field']) && !$this->isDirtyProperty($property)) {
            $value = $this->_getRaw($info['field']);
            if (is_null($value))
                $this->_setRaw($property, null);
            return;
        }

        $object = $this->_getRaw($property);
        if (is_object($object)) {
            if ($object->isNew() || (!$object->isNew() && $save_relation_obj))
                $object->save($this->_error_list);
            $object_id = $object->getId();
            if ($this->_getRaw($info['field']) != $object_id) {
                $this->_setRaw($info['field'], $object_id);
                $this->_markDirtyProperty($info['field']);
            }
        } elseif (is_null($object) && $this->isDirtyProperty($property) &&
            isset($info['can_be_null']) && $info['can_be_null']) {
            $this->_setRaw($info['field'], null);
            $this->_markDirtyProperty($info['field']);
        }
    }

    protected function _savePostRelations()
    {
        foreach ($this->_has_many as $property => $info)
            $this->_savePostRelationCollection($property, $info);

        foreach ($this->_has_many_to_many as $property => $info)
            $this->_savePostRelationCollection($property, $info);

        foreach ($this->_belongs_to as $property => $info)
            $this->_savePostRelationObject($property, $info);
    }

    protected function _savePostRelationCollection($property, $info)
    {
        $collection = $this->_getRaw($property);
        if (is_object($collection))
            $collection->save($this->_error_list);
    }

    protected function _savePostRelationObject($property, $info)
    {
        $object = $this->_getRaw($property);
        if (is_object($object)) {
            $object->set($info['field'], $this->getId());
            $object->save($this->_error_list);
        }
    }

    protected function _addToProperty($property, $value)
    {
        $collection = $this->get($property);
        if (!is_object($collection))
            throw new lmbARException("Collection object info for property '{$property}' is missing");

        $collection->add($value);
    }

    /**
     * Create collection of related objects
     * @param string $relation
     * @param string|object $criteria
     * @return \limb\core\src\lmbCollectionInterface
     */
    function createRelationCollection($relation, $criteria = null)
    {
        $info = $this->getRelationInfo($relation);

        if (isset($info['collection']))
            return new $info['collection']($relation, $this, $criteria, $this->getConnection());
        elseif ($this->_hasOneToManyRelation($relation))
            return new lmbAROneToManyCollection($relation, $this, $criteria, $this->getConnection());
        elseif ($this->_hasManyToManyRelation($relation))
            return new lmbARManyToManyCollection($relation, $this, $criteria, $this->getConnection());
    }

    protected function _hasRelation($property)
    {
        return isset($this->_relations[$property]);
    }

    protected function _hasSingleObjectRelation($property)
    {
        return isset($this->_single_object_relations[$property]);
    }

    protected function _hasCollectionRelation($relation)
    {
        return $this->_hasOneToManyRelation($relation) ||
            $this->_hasManyToManyRelation($relation);
    }

    protected function _canRelationPropertyBeDirty($property, $info)
    {
        if (!isset($info[$property]))
            return false;

        if (($object = $this->_getRaw($property)) &&
            ($object->getId() == $this->_getRaw($info[$property]['field'])))
            return false;
        else
            return true;
    }

    /**
     *  Maps property name to "addTo" form, e.g. "property_name" => "addToPropertyName"
     * @param string
     * @return string
     */
    function mapPropertyToAddToMethod($property)
    {
        return 'addTo' . lmbString::camel_case($property);
    }

    /**
     *  Maps "addTo" to property, e.g. "addToPropertyName" => "property_name"
     * @param string
     * @return string|false
     */
    function mapAddToProperty($method)
    {
        if (substr($method, 0, 5) == 'addTo')
            return lmbString::under_scores(substr($method, 5));

        return false;
    }

    /**
     *  Maps database field to property name
     * @param string
     * @return string
     */
    function mapFieldToProperty($field)
    {
        foreach ($this->_relations as $property => $info) {
            if (isset($info['field']) && $info['field'] == $field)
                return $property;
        }
    }

    protected function _hasBelongsToRelation($property)
    {
        return isset($this->_belongs_to[$property]);
    }

    protected function _hasManyBelongsToRelation($property)
    {
        return isset($this->_many_belongs_to[$property]);
    }

    protected function _hasOneToOneRelation($property)
    {
        return isset($this->_has_one[$property]);
    }

    protected function _hasOneToManyRelation($property)
    {
        return isset($this->_has_many[$property]);
    }

    protected function _hasManyToManyRelation($property)
    {
        return isset($this->_has_many_to_many[$property]);
    }

    protected function _hasAggregatedObjectRelation($property)
    {
        return isset($this->_composed_of[$property]);
    }

    protected function _loadBelongsToObject($property)
    {
        return self::findFirst(
            $this->_belongs_to[$property]['class'],
            array(
                'criteria' => $this->getConnection()->quoteIdentifier($this->_belongs_to[$property]['field']) . ' = ' . $this->getId()
            ),
            $this->getConnection()
        );
    }

    protected function _loadManyBelongsToObject($property)
    {
        $value = $this->_getRaw($this->_many_belongs_to[$property]['field']);
        if (!$value && $this->_canManyBelongsToObjectBeNull($property))
            return null;

        if (isset($this->_many_belongs_to[$property]['throw_exception_on_not_found']))
            $throw_exception = $this->_many_belongs_to[$property]['throw_exception_on_not_found'];
        else
            $throw_exception = true;

        return self::findById(
            $this->_many_belongs_to[$property]['class'],
            $this->get($this->_many_belongs_to[$property]['field']),
            $throw_exception,
            $this->getConnection()
        );
    }

    protected function _loadOneToOneObject($property)
    {
        $value = $this->_getRaw($this->_has_one[$property]['field']);
        if (!$value && $this->_canHasOneObjectBeNull($property))
            return null;

        if (isset($this->_has_one[$property]['throw_exception_on_not_found']))
            $throw_exception = $this->_has_one[$property]['throw_exception_on_not_found'];
        else
            $throw_exception = true;

        return self::findById($this->_has_one[$property]['class'],
            $this->get($this->_has_one[$property]['field']),
            $throw_exception,
            $this->getConnection());
    }

    protected function _canHasOneObjectBeNull($property)
    {
        return isset($this->_has_one[$property]['can_be_null']) &&
            $this->_has_one[$property]['can_be_null'];
    }

    protected function _canManyBelongsToObjectBeNull($property)
    {
        return isset($this->_many_belongs_to[$property]['can_be_null']) &&
            $this->_many_belongs_to[$property]['can_be_null'];
    }

    protected function _loadAggregatedObject($property)
    {
        $class = $this->_composed_of[$property]['class'];
        $mapping = $this->_composed_of[$property]['mapping'] ?? null;

        $object = new $class();

        if ($mapping) {
            foreach ($mapping as $aggregate_field => $ar_field)
                $object->set($aggregate_field, $this->get($ar_field)); // mapping objects
        } else if ($this->_hasProperty($property)) {
            $object->set($property, $this->_getRaw($property));
        }

        return $this->_applySetupMethod($property, $object);
    }

    protected function _applySetupMethod($property, $object)
    {
        if (isset($this->_composed_of[$property]['setup_method'])) {
            $setup_method = $this->_composed_of[$property]['setup_method'];
            if(!method_exists($this, $setup_method))
                throw new lmbARException('No setup method ' . get_class($this) . '::' . $setup_method . '() for aggregated object ' . get_class($object));
            $object = $this->$setup_method($object);
        }

        return $object;
    }

    protected function _mapMethodToClass($method)
    {
        return substr($method, 3);
    }

    protected function _getAggregatedObject($property)
    {
        if (parent::has($property)) {
            $value = $this->_getRaw($property);

            if (is_object($value))
                return $value;
        }

        $object = $this->_loadAggregatedObject($property);
        $this->_setRaw($property, $object);

        return $object;
    }

    protected function _checkDirtinessOfAggregatedObjectsFields()
    {
        foreach ($this->_composed_of as $property => $info) {
            if (!parent::has($property))
                continue;

            $object = $this->_getRaw($property);
            if (!is_object($object))
                continue;

            if (!isset($info['mapping']))
                $mapping = array($property => $property);
            else
                $mapping = $info['mapping'];

            foreach ($mapping as $aggregate_field => $ar_field) {
                if ($ar_field == $this->getPrimaryKeyName())
                    continue;

                $this->_setARField($ar_field, $object->get($aggregate_field));
            }
        }
    }

    protected function _removeOneToOneObjects()
    {
        foreach ($this->_has_one as $property => $info) {
            if (isset($info['cascade_delete']) && !$info['cascade_delete'])
                continue;

            if ($object = $this->get($property))
                $object->destroy();
        }
    }

    protected function _removeOneToManyObjects()
    {
        foreach ($this->_has_many as $property => $info) {
            $collection = $this->get($property);

            if (!$collection)
                continue;

            if (isset($info['nullify']) && $info['nullify'])
                $collection->nullify();
            else
                $collection->removeAll();
        }
    }

    protected function _removeManyToManyRecords()
    {
        foreach ($this->_has_many_to_many as $property => $info) {
            if ($collection = $this->get($property))
                $collection->removeAll();
        }
    }

    protected function _removeBelongsToRelations()
    {
        foreach ($this->_belongs_to as $property => $info) {
            if ($parent = $this->get($property)) {
                $parent->set($info['field'], null);
                $parent->save();
            }
        }
    }

    protected function _canImportProperty($property)
    {
        if ($this->isNew())
            return true;

        if ($property == $this->_primary_key_name)
            return false;

        return true;
    }

    protected function _importCollection($property, $value, $class)
    {
        if (is_array($value)) {
            $objects = array();
            foreach ($value as $item) {
                if (is_numeric($item))
                    $objects[] = new $class((int)$item, $this->getConnection());
                elseif (is_object($item))
                    $objects[] = $item;
            }
            $this->get($property)->set($objects);
        }
    }

    protected function _importEntity($property, $value, $class)
    {
        if (is_numeric($value)) {
            $obj = new $class((int)$value, $this->getConnection());
            $this->set($property, $obj);
        } elseif (is_object($value))
            $this->set($property, $value);
        elseif (is_null($value) || strcasecmp($value, 'null') === 0 || ($value === ''))
            $this->set($property, null);
    }

    protected function _importAggregatedObject($property, $obj)
    {
        if (is_object($obj)) {
            $this->set($property, $obj);
            return;
        }

        $this->set($property, $this->_loadAggregatedObject($property));
    }
}
