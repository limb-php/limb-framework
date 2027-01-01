<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\dbal\cases\driver;

use limb\dbal\src\drivers\lmbDbColumnInfo;
use limb\dbal\src\drivers\lmbDbTableInfo;
use limb\dbal\src\drivers\lmbDbTypeInfo;

abstract class DriverColumnInfoTestBase extends DriverMetaTestBase
{
    protected $table;

    function setUp(): void
    {
        $dbinfo = $this->connection->getDatabaseInfo();
        $this->table = $dbinfo->getTable('standard_types');
    }

    function tearDown(): void
    {
        unset($this->table);

        parent::tearDown();
    }

    function testGetColumn()
    {
        $column = $this->table->getColumn('type_varchar');
        $this->assertInstanceOf(lmbDbColumnInfo::class, $column);
    }

    function testGetName()
    {
        $this->assertEquals('type_varchar', $this->table->getColumn('type_varchar')->getName());
    }

    function testGetTable()
    {
        $this->assertInstanceOf(lmbDbTableInfo::class, $this->table->getColumn('type_varchar')->getTable());
    }

    function testGetType()
    {
        $this->assertEquals(lmbDbTypeInfo::TYPE_SMALLINT, $this->table->getColumn('type_smallint')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_INTEGER, $this->table->getColumn('type_integer')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_CHAR, $this->table->getColumn('type_char')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_VARCHAR, $this->table->getColumn('type_varchar')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_CLOB, $this->table->getColumn('type_clob')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_DOUBLE, $this->table->getColumn('type_double')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_DECIMAL, $this->table->getColumn('type_decimal')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_TIMESTAMP, $this->table->getColumn('type_timestamp')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_DATE, $this->table->getColumn('type_date')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_TIME, $this->table->getColumn('type_time')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_BLOB, $this->table->getColumn('type_blob')->getType());
    }

    function testGetSize()
    {
        $this->assertEquals(30, $this->table->getColumn('type_char')->getSize());
        $this->assertEquals(30, $this->table->getColumn('type_varchar')->getSize());
    }

    function testGetScale()
    {
        $this->assertEquals(2, $this->table->getColumn('type_decimal')->getScale());
    }

    function testIsNullable()
    {
        $this->assertTrue($this->table->getColumn('type_varchar')->isNullable());
    }
}
