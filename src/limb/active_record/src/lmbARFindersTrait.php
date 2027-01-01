<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\active_record\src;

use limb\active_record\src\exception\lmbARException;
use limb\active_record\src\exception\lmbARNotFoundException;
use limb\dbal\src\criteria\lmbSQLCriteria;
use limb\dbal\src\criteria\lmbSQLFieldCriteria;
use limb\core\src\lmbCollection;
use limb\core\src\exception\lmbNoSuchMethodException;

/**
 * Finder/query facade, extracted from lmbActiveRecord.
 *
 * Holds the static finders (find/findFirst/findById/findByIds/findBySql/
 * findFirstBySql/findAllRecords), their protected *_find* hooks, newQuery(),
 * the record-set decorators, and the __call/__callStatic magic that routes
 * unknown methods to the query builder (the "dynamic finder" facade).
 */
trait lmbARFindersTrait
{
    public function newQuery()
    {
        return lmbARQuery::create($this, array(), $this->getConnection());
    }

    public static function __callStatic($method, $parameters)
    {
        return (new static)->$method(...$parameters);
    }

    public function __call($method, $args = array())
    {
        try {
            return parent::__call($method, $args);
        } catch (lmbNoSuchMethodException $parent_ex) {
            if ($property = $this->mapAddToProperty($method)) {
                $this->_addToProperty($property, $args[0]);
            } else {
                try {
                    return $this->newQuery()->{$method}(...$args);
                } catch (\Error|\BadMethodCallException $query_ex) {
                    throw $parent_ex;
                }
            }
        }
    }

    protected static function _isCriteria($params)
    {
        if (is_object($params) || is_string($params))
            return true;

        if (is_array($params) && sizeof($params)) {
            foreach ($params as $key => $value) {
                //remove obsolete check for 'first' property
                if (!is_int($key) || $value == 'first')
                    return false;
            }
            return true;
        }
        return false;
    }

    /**
     *  Finds one instance of object in database, this method is actually a wrapper around find()
     * @param string $class_name class name of the object
     * @param mixed $magic_params misc magic params
     * @param object $conn database connection object
     * @return lmbActiveRecord|null
     * @see find()
     */
    static function findFirst($class_name, $magic_params = null, $conn = null)
    {
        if (!class_exists($class_name, true))
            throw new lmbARException("Could not find class '$class_name'");

        $params = [];
        if (self::_isCriteria($magic_params))
            $params = array('criteria' => $magic_params);
        elseif (is_array($magic_params))
            $params = $magic_params;

        if (!is_object($conn))
            $conn = self::getDefaultConnection();

        $obj = new $class_name(null, $conn);
        return $obj->_findFirst($params);
    }

    /**
     *  Userland filter for findFirst() static method
     * @param mixed $params misc magic params
     * @return static|null
     * @see findFirst()
     */
    protected function _findFirst($params)
    {
        if (isset($params['fields']) && is_array($params['fields']))
            $this->setLazyAttributesExcept($params['fields']);

        $params['limit'] = 1;

        $query = lmbARQuery::create($this, $params, $this->getConnection());
        $rs = $query->fetch();

        $rs->rewind();
        if ($rs->valid())
            return $rs->current();

        return null;
    }

    /**
     *  Finds one instance of object in database using object id, this method is actually a wrapper around find()
     * @param string $class_name class name of the object
     * @param integer $id object id
     * @param bool $throw_exception object id
     * @param lmbDbConnectionInterface|null $conn database connection object
     * @return static|null
     * @see find()
     */
    static function findById($class_name, $id = null, $throw_exception = true, $conn = null)
    {
        if (!class_exists($class_name, true))
            throw new lmbARException("Could not find class '$class_name'");

        if (!is_object($conn))
            $conn = self::getDefaultConnection();

        $obj = new $class_name(null, $conn);
        return $obj->_findById($id, $throw_exception);
    }

    /**
     *  Userland filter for findById() static method
     * @param integer $id_or_arr object id
     * @param bool $throw_exception
     * @return static|null
     * @see findById()
     */
    protected function _findById($id_or_arr, $throw_exception)
    {
        if (is_array($id_or_arr)) {
            if (!isset($id_or_arr['id']))
                throw new lmbARException("Criteria attribute 'id' is required for findById");

            $params = $id_or_arr;
            //avoiding possible recursion
            unset($params['id']);

            $id = (int)$id_or_arr['id'];
            $params['criteria'] = $this->getConnection()->quoteIdentifier($this->_primary_key_name) . '=' . $id;
        } else {
            $id = (int)$id_or_arr;
            $params = array(
                'criteria' => $this->getConnection()->quoteIdentifier($this->_primary_key_name) . '=' . $id
            );
        }

        $object = $this->_findFirst($params);
        if ($object) {
            return $object;
        } elseif ($throw_exception) {
            throw new lmbARNotFoundException(get_class($this), $id);
        }

        return null;
    }

    /**
     *  Finds a collection of objects in database using array of object ids, this method is actually a wrapper around find()
     * @param string $class_name class name of the object
     * @param array $ids object ids
     * @param mixed $params misc magic params
     * @param object $conn database connection object
     * @return \Iterator
     * @see find()
     */
    static function findByIds($class_name, $ids = null, $params = null, $conn = null)
    {
        if (!class_exists($class_name, true))
            throw new lmbARException("Could not find class '$class_name'");

        if (!is_object($conn))
            $conn = self::getDefaultConnection();

        $obj = new $class_name(null, $conn);
        return $obj->_findByIds($ids, $params);
    }

    /**
     *  Userland filter for findByIds() static method
     * @param array $ids object ids
     * @param mixed $params misc magic params
     * @return \Iterator
     * @see findByIds()
     */
    protected function _findByIds($ids, $params = null)
    {
        if (!is_array($ids) || !sizeof($ids))
            return new lmbCollection();

        if (self::_isCriteria($params))
            $params = array('criteria' => $params);

        if (isset($params['criteria'])) {
            if (is_string($params['criteria']))
                $params['criteria'] = new lmbSQLCriteria($params['criteria']);

            $params['criteria']->addAnd(new lmbSQLFieldCriteria($this->getTableName() . '.' . $this->_primary_key_name, $ids, lmbSQLFieldCriteria::IN));
        }
        else
            $params['criteria'] = new lmbSQLFieldCriteria($this->getTableName() . '.' . $this->_primary_key_name, $ids, lmbSQLFieldCriteria::IN);

        return $this->_find($params);
    }

    /**
     *  Finds a collection of objects in database using raw SQL
     * @param string $class_name class name of the object
     * @param string $sql SQL
     * @param object $conn database connection object
     * @return \Iterator
     */
    static function findBySql($class_name, $sql = null, $conn = null)
    {
        if (!is_object($conn))
            $conn = self::getDefaultConnection();

        $stmt = $conn->newStatement($sql);
        return self::decorateRecordSet($stmt->getRecordSet(), $class_name, $conn);
    }

    /**
     *  Finds first object in database using raw SQL
     * @param string $class_name class name of the object
     * @param string $sql SQL query
     * @param object $conn database connection object
     * @return lmbActiveRecord|false
     */
    static function findFirstBySql($class_name, $sql = null, $conn = null)
    {
        $rs = self::findBySql($class_name, $sql, $conn);
        $rs->paginate(0, 1);
        $rs->rewind();
        if ($rs->valid())
            return $rs->current();

        return false;
    }

    /**
     *  Generic objects finder.
     *  Using misc magic params it's possible to pass different search parameters.
     *  If passed as an array magic params can have the following properties:
     *   - <b>criteria</b> - apply specified criteria to collection can be a plain string or criteria object
     *   - <b>limit,offset</b> - apply limit,offset to collection
     *   - <b>sort</b>  - sort collection by specified fields, e.g array('id' => 'desc', 'name' => 'asc')
     *   - <b>first</b> - return the first object of collection
     *  Some examples:
     *  <code>
     *  //generic way to find a collection of objects using magic params,
     *  //in this case we want collection:
     *  // - to match 'name="hey"' criteria
     *  // - ordered by 'id' property using descendant sort
     *  // - limited to 3 items
     *  $books = self::find('Book', array('criteria' => 'name="hey"',
     *                                                 'sort' => array('id' => 'desc'),
     *                                                 'limit' => 3));
     *  //returns a collection of all Book objects in database
     *  $books = self::find('Book');
     *  //returns one object with specified id
     *  $books = self::find('Book', 1);
     *  //returns a collection of objects which match plain text criteria
     *  $books = self::find('Book', 'name="hey"');
     *  //returns a collection of objects which match criteria with placeholders
     *  $books = self::find('Book', array('name=? and author=?', 'hey', 'bob'));
     *  //returns a collection of objects which match object criteria
     *  $books = self::find('Book',
     *                                    new lmbSQLFieldCriteria('name', 'hey'));
     *  </code>
     * @TODO refactor: separate "find" (collection) and "get" (single object) functionality
     * @param string $class_name class name of the object
     * @param mixed $magic_params misc magic params
     * @param object $conn database connection object
     * @return lmbDbRecordSetInterface|lmbCollectionInterface|static|null
     */
    static function find($class_name = null, $magic_params = null, $conn = null)
    {
        if (!is_object($conn))
            $conn = self::getDefaultConnection();

        if (self::_isCriteria($magic_params))
            $params = array('criteria' => $magic_params);
        elseif (is_int($magic_params) || (is_array($magic_params) && isset($magic_params['id'])))
            return self::findById($class_name, $magic_params, false, $conn);
        elseif (is_null($magic_params))
            $params = array();
        elseif (!is_array($magic_params))
            throw new lmbARException("Invalid magic params", array($magic_params));
        else
            $params = $magic_params;

        if (!class_exists($class_name, true))
            throw new lmbARException("Could not find class '$class_name'");

        $obj = new $class_name(null, $conn);

        return $obj->_find($params);
    }

    /**
     *  Userland filter for find() static method
     * @param mixed $params misc magic params
     * @return static|null|\Iterator
     * @see find()
     */
    protected function _find($params = array())
    {
        if (isset($params['fields']) && is_array($params['fields']))
            $this->setLazyAttributesExcept($params['fields']);

        /** @TODO BC: legacy */
        foreach (array_values($params) as $value) {
            if (is_string($value) && $value == 'first') {
                return $this->_findFirst($params);
            }
        }

        $query = lmbARQuery::create($this, $params, $this->getConnection());
        $rs = $query->fetch();

        if (isset($params['limit']))
            $rs->paginate($params['offset'] ?? 0, $params['limit']);

        return $rs;
    }

    /**
     *  Finds a collection of records(not lmbActiveRecord objects!) from database table
     * @param string|object $criteria filtering criteria
     * @param array $params params
     * @return \Iterator
     */
    function findAllRecords($criteria = null, $params = array())
    {
        $magic_params = array_merge($params, array('criteria' => $criteria));

        $query = lmbARQuery::create(static::class, $magic_params, $this->getConnection());
        return $query->fetch($decorate = false);
    }

    /**
     *  Decorates database recordset with special decorator which converts each record into
     *  corresponding lmbActiveRecord object.
     * @param \Iterator $rs
     * @param string $class wrapper class name
     * @param object|null $conn database connection object
     * @see lmbARRecordSetDecorator
     */
    static function decorateRecordSet($rs, $class, $conn = null)
    {
        if (!is_object($conn))
            $conn = self::getDefaultConnection();

        return new lmbARRecordSetDecorator($rs, $class, $conn);
    }

    function _decorateRecordSet($rs)
    {
        return new lmbARRecordSetDecorator($rs, get_class($this), $this->getConnection());
    }
}
