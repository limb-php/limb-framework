<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\session\cases;

require_once(dirname(__FILE__) . '/init.inc.php');

use limb\session\src\lmbSessionNativeStorage;
use limb\core\src\lmbEnv;
use PHPUnit\Framework\TestCase;

class lmbSessionNativeStorageTest extends TestCase
{
    protected string $save_path;
    protected lmbSessionNativeStorage $driver;

    protected function setUp(): void
    {
        $base_dir = rtrim((string)lmbEnv::get('LIMB_VAR_DIR'), '/\\');
        $this->save_path = $base_dir . DIRECTORY_SEPARATOR . 'native-storage-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($this->save_path, 0777, true) || is_dir($this->save_path));

        $this->driver = new lmbSessionNativeStorage(null, $this->save_path);
        $this->assertTrue($this->driver->open('', 'lmb_native_test'));
    }

    protected function tearDown(): void
    {
        $this->driver->close();
        $this->_removeDirectory($this->save_path);
    }

    protected function _removeDirectory(string $dir): void
    {
        if (!is_dir($dir))
            return;

        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..')
                continue;

            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path))
                $this->_removeDirectory($path);
            else
                @unlink($path);
        }

        @rmdir($dir);
    }

    public function testStorageOpen(): void
    {
        $this->assertTrue($this->driver->open('', 'lmb_native_test'));
    }

    public function testStorageClose(): void
    {
        $this->assertTrue($this->driver->close());
    }

    public function testReadMissingSessionReturnsEmptyString(): void
    {
        $this->assertSame('', $this->driver->read('missingsessionid123456'));
    }

    public function testWriteReadAndDestroy(): void
    {
        $id = 'testsessionid1234567890';
        $data = 'foo|s:3:"bar";';

        $this->assertTrue($this->driver->write($id, $data));
        $this->assertSame($data, $this->driver->read($id));

        $file = $this->save_path . DIRECTORY_SEPARATOR . 'sess_' . $id;
        $this->assertFileExists($file);
        $this->assertTrue($this->driver->destroy($id));
        $this->assertFileDoesNotExist($file);
    }

    public function testDestroyMissingSessionReturnsTrue(): void
    {
        $this->assertTrue($this->driver->destroy('missingsessionid123456'));
    }

    public function testRejectsInvalidSessionId(): void
    {
        $this->assertFalse($this->driver->read('../outside'));
        $this->assertFalse($this->driver->write('../outside', 'data'));
        $this->assertFalse($this->driver->destroy('../outside'));
    }

    public function testGcRemovesOnlyExpiredSessions(): void
    {
        $old = 'oldsessionid1234567890';
        $fresh = 'freshsessionid12345678';

        $this->assertTrue($this->driver->write($old, 'old-data'));
        $this->assertTrue($this->driver->write($fresh, 'fresh-data'));
        $this->driver->close();

        $old_file = $this->save_path . DIRECTORY_SEPARATOR . 'sess_' . $old;
        $fresh_file = $this->save_path . DIRECTORY_SEPARATOR . 'sess_' . $fresh;
        $this->assertTrue(touch($old_file, time() - 120));

        $this->assertSame(1, $this->driver->gc(60));
        $this->assertFileDoesNotExist($old_file);
        $this->assertFileExists($fresh_file);
    }

    public function testGcUsesConfiguredMaxLifetime(): void
    {
        $driver = new lmbSessionNativeStorage(60, $this->save_path);
        $this->assertTrue($driver->open('', 'lmb_native_test'));

        $id = 'configuredlifetime123456';
        $this->assertTrue($driver->write($id, 'data'));
        $driver->close();

        $file = $this->save_path . DIRECTORY_SEPARATOR . 'sess_' . $id;
        $this->assertTrue(touch($file, time() - 120));

        $this->assertSame(1, $driver->gc(null));
        $this->assertFileDoesNotExist($file);
    }

    public function testOpenRejectsMissingSavePath(): void
    {
        $missing = $this->save_path . DIRECTORY_SEPARATOR . 'missing';
        $driver = new lmbSessionNativeStorage(null, $missing);

        $this->assertFalse($driver->open('', 'lmb_native_test'));
    }

    public function testNestedSavePathAndMkdir(): void
    {
        $id = 'nestedsessionid12345678';
        $driver = new lmbSessionNativeStorage();

        $this->assertTrue($driver->open('2;0700;' . $this->save_path, 'lmb_native_test'));
        $this->assertTrue($driver->write($id, 'nested'));
        $driver->close();

        $file = $this->save_path . DIRECTORY_SEPARATOR . $id[0] . DIRECTORY_SEPARATOR . $id[1] . DIRECTORY_SEPARATOR . 'sess_' . $id;
        $this->assertFileExists($file);
    }
}
