<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\dbal\cases\driver\sqlite;

use limb\toolkit\src\lmbToolkit;
use limb\dbal\src\drivers\lmbDbTypeInfo;
use tests\dbal\cases\driver\DriverColumnInfoTestBase;

require_once(dirname(__FILE__) . '/init.inc.php');

class lmbSqliteColumnInfoTest extends DriverColumnInfoTestBase
{
    public static function setUpBeforeClass(): void
    {
        include (dirname(__FILE__) . '/.setup.php');
    }

    function setUp(): void
    {
        $this->connection = lmbToolkit::instance()->getDefaultDbConnection();
        if($this->connection->getType() != 'sqlite')
            $this->markTestSkipped("Wrong connection to SQLITE");

        DriverSqliteSetup($this->connection);

        parent::setUp();
    }

    function testGetTypeDriverSpecific()
    {
        $this->assertEquals(lmbDbTypeInfo::TYPE_SMALLINT, $this->table->getColumn('type_boolean')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_FLOAT, $this->table->getColumn('type_float')->getType());
    }

    function testIdColumnNullable()
    {
        $this->assertTrue($this->table->getColumn('id')->isNullable());
    }
}
