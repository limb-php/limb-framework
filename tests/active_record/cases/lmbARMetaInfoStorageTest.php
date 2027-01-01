<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\active_record\cases;

use PHPUnit\Framework\TestCase;
use limb\active_record\src\lmbARMetaInfoStorage;
use limb\dbal\src\drivers\lmbDbConnectionInterface;
use limb\dbal\src\lmbTableGateway;
use limb\toolkit\src\lmbToolkit;

require_once(dirname(__FILE__) . '/init.inc.php');

class lmbARMetaInfoStorageTest extends TestCase
{
    private $original_toolkit;

    protected function setUp(): void
    {
        lmbARMetaInfoStorage::clearCache();
        $this->original_toolkit = self::toolkitInstance();
    }

    protected function tearDown(): void
    {
        self::setToolkitInstance($this->original_toolkit);
        lmbARMetaInfoStorage::clearCache();
    }

    private static function toolkitInstance()
    {
        $ref = new \ReflectionProperty(lmbToolkit::class, '_instance');
        $ref->setAccessible(true);

        return $ref->getValue();
    }

    private static function setToolkitInstance($value): void
    {
        $ref = new \ReflectionProperty(lmbToolkit::class, '_instance');
        $ref->setAccessible(true);
        $ref->setValue(null, $value);
    }

    function testMetaInfoIsCachedPerConnection()
    {
        $conn_a = $this->createMock(lmbDbConnectionInterface::class);
        $conn_a->method('getDsnString')->willReturn('mysql://db_a');

        $conn_b = $this->createMock(lmbDbConnectionInterface::class);
        $conn_b->method('getDsnString')->willReturn('mysql://db_b');

        $toolkit = $this->getMockBuilder(lmbToolkit::class)
            ->disableOriginalConstructor()
            ->addMethods(['createTableGateway'])
            ->getMock();

        $toolkit->method('createTableGateway')->willReturnCallback(
            function ($table_name, $conn) {
                $gateway = $this->createMock(lmbTableGateway::class);
                $gateway->method('getColumnNames')->willReturn([]);
                $gateway->method('getConnection')->willReturn($conn);

                return $gateway;
            }
        );

        self::setToolkitInstance($toolkit);

        $meta_a = lmbARMetaInfoStorage::getDbMetaInfo('some_table', $conn_a);
        $meta_b = lmbARMetaInfoStorage::getDbMetaInfo('some_table', $conn_b);

        $this->assertNotSame($meta_a, $meta_b);
        $this->assertSame($conn_a, $meta_a->getDbTable()->getConnection());
        $this->assertSame($conn_b, $meta_b->getDbTable()->getConnection());
    }
}
