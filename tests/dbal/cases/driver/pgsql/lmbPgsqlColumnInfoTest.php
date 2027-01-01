<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\dbal\cases\driver\pgsql;

use limb\toolkit\src\lmbToolkit;
use limb\dbal\src\drivers\lmbDbTypeInfo;
use tests\dbal\cases\driver\DriverColumnInfoTestBase;

require_once(dirname(__FILE__) . '/init.inc.php');

class lmbPgsqlColumnInfoTest extends DriverColumnInfoTestBase
{
    public static function setUpBeforeClass(): void
    {
        include (dirname(__FILE__) . '/.setup.php');
    }

    function setUp(): void
    {
        //$this->markTestSkipped();

        $this->connection = lmbToolkit::instance()->getDefaultDbConnection();
        DriverPgsqlSetup($this->connection->getConnectionId());

        parent::setUp();
    }

    function testGetTypeDriverSpecific()
    {
        $this->assertEquals(lmbDbTypeInfo::TYPE_BOOLEAN, $this->table->getColumn('type_boolean')->getType());
        $this->assertEquals(lmbDbTypeInfo::TYPE_DOUBLE, $this->table->getColumn('type_float')->getType());
    }

    function testIdColumnNullable()
    {
        $this->assertFalse($this->table->getColumn('id')->isNullable());
    }
}
