<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\dbal\src\query;

use limb\dbal\src\drivers\lmbDbStatementInterface;

/**
 * class lmbInsertOnDuplicateUpdateQuery.
 *
 * @package dbal
 * @version $Id: lmbInsertOnDuplicateUpdateQuery.php 7165 2008-08-29 11:15:26Z
 */
class lmbInsertOnDuplicateUpdateQuery extends lmbCriteriaQuery
{
    protected $_table;
    protected $_fields = array();
    protected $_set_values = array();
    protected $_primary_key_name;

    function __construct($table, $primary_key_name = 'id', $conn = null)
    {
        // Backward compatibility for the old ($table, $conn) signature.
        if ($primary_key_name instanceof \limb\dbal\src\drivers\lmbDbConnectionInterface) {
            $conn = $primary_key_name;
            $primary_key_name = 'id';
        }

        $this->_table = $table;
        $this->_primary_key_name = $primary_key_name;

        $this->setConnection($conn);

        parent::__construct($this->getLexer()->getInsertOnDuplicateQueryTemplate());

        $this->_registerHint('table');
        $this->_registerHint('primary_key_name');
        $this->_registerHint('values');
        $this->_registerHint('new_values');
    }

    function addField($field, $value = null)
    {
        $this->_fields[$field] = $value;
        $this->_registerHint('fields');
        return $this;
    }

    protected function _getTableHint()
    {
        return $this->getConnection()->quoteIdentifier($this->_table);
    }

    protected function _getPrimaryKeyNameHint()
    {
        return $this->getConnection()->quoteIdentifier($this->_primary_key_name);
    }

    protected function _getFieldsHint()
    {
        return implode(',', array_map(array($this->getConnection(), 'quoteIdentifier'), array_keys($this->_fields)));
    }

    protected function _getValuesHint()
    {
        $values = array();
        foreach ($this->_fields as $field => $value) {
            if ($value !== null)
                $this->_set_values[$field] = $value;

            $values[] = ":{$field}:";
        }

        return implode(',', $values);
    }

    protected function _getNewValuesHint()
    {
        $values = array();
        foreach ($this->_fields as $field => $value)
            $values[] = $this->getConnection()->quoteIdentifier($field) . " = :{$field}:";

        return implode(',', $values);
    }

    function getStatement(): lmbDbStatementInterface
    {
        $stmt = parent::getStatement();
        foreach ($this->_set_values as $key => $value)
            $stmt->set($key, $value);

        return $stmt;
    }

    /**
     * @param \limb\dbal\src\drivers\lmbDbConnectionInterface $connection
     */
    static function isSupportedByDbConnection($connection)
    {
        return in_array($connection->getType(), ['mysql', 'pgsql', 'sqlite']);
    }

}
