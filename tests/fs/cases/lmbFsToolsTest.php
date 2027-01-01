<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\fs\cases;

require_once(dirname(__FILE__) . '/init.inc.php');

use PHPUnit\Framework\TestCase;
use limb\fs\src\toolkit\lmbFsTools;
use limb\core\src\lmbEnv;
use limb\fs\src\lmbFileLocator;
use limb\fs\src\lmbCachingFileLocator;

class lmbFsToolsTest extends TestCase
{
    /**
     * @var lmbFsTools
     */
    protected $tools;
    protected $old_mode;
    protected $old_var_dir;

    function setUp(): void
    {
        $this->tools = new lmbFsTools();
        $this->old_mode = lmbEnv::get('LIMB_APP_MODE');
        $this->old_var_dir = lmbEnv::get('LIMB_VAR_DIR');
    }

    function tearDown(): void
    {
        $this->_restoreEnv('LIMB_APP_MODE', $this->old_mode);
        $this->_restoreEnv('LIMB_VAR_DIR', $this->old_var_dir);
    }

    protected function _restoreEnv($name, $value): void
    {
        if ($value === null)
            lmbEnv::remove($name);
        else
            lmbEnv::set($name, $value);
    }

    function testGetFilesLocator_CacheConditions()
    {
        $old_mode = lmbEnv::get('LIMB_APP_MODE');
        $old_var_dir = lmbEnv::get('LIMB_VAR_DIR');
        lmbEnv::set('LIMB_APP_MODE', 'devel');
        lmbEnv::remove('LIMB_VAR_DIR');

        $this->assertInstanceOf(lmbFileLocator::class, $this->tools->getFileLocator('foo', 'locator1'));

        lmbEnv::set('LIMB_VAR_DIR', $old_var_dir);
        $this->assertInstanceOf(lmbFileLocator::class, $this->tools->getFileLocator('foo', 'locator2'));

        lmbEnv::set('LIMB_APP_MODE', 'production');
        $this->assertInstanceOf(lmbCachingFileLocator::class, $this->tools->getFileLocator('foo', 'locator3'));

        lmbEnv::set('LIMB_APP_MODE', $old_mode);
    }

    function testGetFileLocator_SameNameDifferentPaths_ReturnsDifferentLocators()
    {
        lmbEnv::set('LIMB_APP_MODE', 'devel');

        $locator1 = $this->tools->getFileLocator('path/a', 'same_name');
        $locator2 = $this->tools->getFileLocator('path/b', 'same_name');

        $this->assertNotSame($locator1, $locator2);
    }

    function testGetFileLocator_SameNameSamePaths_ReturnsSameLocator()
    {
        lmbEnv::set('LIMB_APP_MODE', 'devel');

        $locator1 = $this->tools->getFileLocator('path/a', 'same_name');
        $locator2 = $this->tools->getFileLocator('path/a', 'same_name');

        $this->assertSame($locator1, $locator2);
    }

    function testGetFileLocator_NullName_StringPaths()
    {
        lmbEnv::set('LIMB_APP_MODE', 'devel');

        $locator1 = $this->tools->getFileLocator('path/a');
        $locator2 = $this->tools->getFileLocator('path/a');

        $this->assertInstanceOf(lmbFileLocator::class, $locator1);
        $this->assertSame($locator1, $locator2);
    }

    function testGetFileLocator_NullName_ArrayPaths()
    {
        lmbEnv::set('LIMB_APP_MODE', 'devel');

        $locator1 = $this->tools->getFileLocator(['path/a', 'path/b']);
        $locator2 = $this->tools->getFileLocator(['path/a', 'path/b']);

        $this->assertInstanceOf(lmbFileLocator::class, $locator1);
        $this->assertSame($locator1, $locator2);
    }

}
