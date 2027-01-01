<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\active_record\src;

use limb\dbal\src\criteria\lmbSQLCriteria;

/**
 * Single-table inheritance (STI), extracted from lmbActiveRecord.
 *
 * The protected static $_inheritance_field and instance $_is_inheritable stay
 * on lmbActiveRecord; this trait holds the behaviour: the inheritance-field
 * accessors, the class-path/criteria helpers, and addClassCriteria().
 */
trait lmbARInheritanceTrait
{
    /**
     *  Returns current single table inheritance column name
     * @return string
     */
    static function getInheritanceField()
    {
        return self::$_inheritance_field;
    }

    /**
     *  Allows to override default single table inheritance column name
     * @param string $field
     */
    static function setInheritanceField($field)
    {
        return self::$_inheritance_field = $field;
    }

    protected function _isInheritable()
    {
        if (!is_null($this->_is_inheritable))
            return $this->_is_inheritable;

        $this->_is_inheritable = $this->getDbMetaInfo()->hasColumn(self::$_inheritance_field);
        return $this->_is_inheritable;
    }

    /**
     *  Adds class name criterion to passed in criteria
     * @param string|array|lmbSQLCriteria $criteria criteria
     * @return lmbSQLCriteria
     */
    function addClassCriteria($criteria)
    {
        if (!is_object($criteria))
            $criteria = lmbSQLCriteria::objectify($criteria);

        if ($this->_isInheritable())
            $criteria = $this->_getInheritanceCriteria()->add($criteria);

        return $criteria;
    }

    protected function _getInheritanceCriteria()
    {
        return lmbSQLCriteria::like(
            $this->getTableName() . '.' . $this->getInheritanceField(),
            str_replace("\\", "\\\\", $this->_getInheritancePath()) . "%"
        );
    }

    protected function _getInheritancePath()
    {
        $class = get_class($this);
        $path = "$class|";
        while ($class = get_parent_class($class)) {
            if ($class == __CLASS__)
                break;
            $path = "$class|$path";
        }
        return $path;
    }

    static function decodeInheritancePath($path)
    {
        $items = explode('|', $path);
        array_pop($items);//removing last empty item
        return $items;
    }

    static function getInheritanceClass($obj)
    {
        $decoded_path = self::decodeInheritancePath($obj[self::$_inheritance_field]);
        return end($decoded_path);
    }
}
