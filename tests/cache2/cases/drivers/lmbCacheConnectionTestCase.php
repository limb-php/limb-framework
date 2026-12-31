<?php
/*
* Limb PHP Framework
*
* @license    LGPL http://www.gnu.org/copyleft/lesser.html
*/

namespace tests\cache2\cases\drivers;

require_once(dirname(__FILE__) . '/../.setup.php');

use limb\cache2\src\drivers\lmbCacheAbstractConnection;
use PHPUnit\Framework\TestCase;
use limb\core\src\lmbEnv;
use limb\core\src\lmbObject;
use limb\net\src\lmbUri;
use limb\cache2\src\lmbCacheFactory;
use tests\cache2\cases\src\CacheableFooBarClass;

abstract class lmbCacheConnectionTestCase extends TestCase
{
    /**
     * @var lmbUri
     */
    protected $dsn;
    /**
     * @var lmbCacheAbstractConnection
     */
    protected $cache;

    public static function setUpBeforeClass(): void
    {
        \lmb_tests_init_db_dsn('mysql_dsn');
        \lmb_tests_setup_db(dirname(__FILE__) . '/../.fixture/init_tests.');
    }

    function setUp(): void
    {
        parent::setUp();

        $this->cache = lmbCacheFactory::createConnection($this->dsn);
    }

    function tearDown(): void
    {
        @unlink(lmb_var_dir() . '/diff_thread.php');
        $this->cache->flush();
    }

    protected function _getUniqueId($prefix): string
    {
        return $prefix . mt_rand();
    }

    function testGet_Negative()
    {
        $id = $this->_getUniqueId('testGet_Negative');
        $this->assertNull($this->cache->get($id));
    }

    function testGet_Positive()
    {
        $this->cache->set($id = $this->_getUniqueId('testGet_Positive'), $v = 'value');
        $var = $this->cache->get($id);
        $this->assertEquals($v, $var);
    }

    function testGet_Positive_Multiple()
    {
        $id1 = $this->_getUniqueId('testGet_Positive_Multiple1');
        $id2 = $this->_getUniqueId('testGet_Positive_Multiple2');
        $id3 = $this->_getUniqueId('testGet_Positive_Multiple3');

        $this->cache->set($id1, $v1 = 'value1');
        $this->cache->set($id2, $v2 = 'value2');

        $var = $this->cache->get(array($id1, $id2, $id3));

        $this->assertEquals($v1, $var[$id1]);
        $this->assertEquals($v2, $var[$id2]);
        $this->assertNull($var[$id3]);
    }

    function testGet_Positive_Multiple_WithZero()
    {
        $id1 = $this->_getUniqueId('testGet_Positive_Multiple_WithZero');

        $this->cache->add($id1, $v1 = 0);

        $var = $this->cache->get(array($id1));

        $this->assertEquals($v1, $var[$id1]);
    }

    function testGet_Positive_FalseValue()
    {
        $this->cache->set($id = $this->_getUniqueId('testGet_Positive_FalseValue'), $v = false);
        $var = $this->cache->get($id);
        $this->assertEquals($var, $v);
    }

    function testAdd()
    {
        $this->cache->add($id = $this->_getUniqueId('testAdd'), $v = 'value');
        $var = $this->cache->get($id);
        $this->assertEquals($v, $var);
    }

    function testAddNonUnique()
    {
        $this->assertTrue($this->cache->add($id = $this->_getUniqueId('testAddNonUnique'), $v = 'value'));
        $this->assertFalse($this->cache->add($id, $v));
    }

    function testSet()
    {
        foreach ($this->_getCachedValues() as $position => $v2) {
            $this->cache->set($id = $this->_getUniqueId('testSet' . $position), $v2);
            $cache_value = $this->cache->get($id);
            $this->assertEquals($cache_value, $v2);
        }
    }

    function testDelete()
    {
        $this->cache->set($id1 = $this->_getUniqueId('testDelete1'), $v1 = 'value1');
        $this->cache->set($id2 = $this->_getUniqueId('testDelete2'), $v2 = 'value2');

        $this->cache->delete($id1);

        $this->assertNull($this->cache->get($id1));

        $cache_value = $this->cache->get($id2);
        $this->assertEquals($cache_value, $v2);
    }

    function testFlush()
    {
        $this->cache->set($id = $this->_getUniqueId('testFlush1'), $value = 'value1');

        $this->cache->flush();

        $this->assertNull($this->cache->get($id));
    }

    function testGetWithTtl_sameThread()
    {
        $value = 'value';
        $this->cache->set($id_short = $this->_getUniqueId('testGetWithTtl_sameThread1'), $value, $ttl = 1);
        $this->cache->set($id_long = $this->_getUniqueId('testGetWithTtl_sameThread2'), $value, $ttl = 10);
        sleep(2);
        $this->assertNull($this->cache->get($id_short));
        $this->assertEquals($value, $this->cache->get($id_long));
    }

    function testGetWithTtl_differentThread()
    {
        $value = 'value';
        $this->cache->set($id_short = $this->_getUniqueId('testGetWithTtl_differentThread1'), $value, $ttl = 1);
        $this->cache->set($id_long = $this->_getUniqueId('testGetWithTtl_differentThread2'), $value, $ttl = 10);
        sleep(2);
        $this->assertNull($this->_makeGetFromDifferentThread($id_short));
        $this->assertEquals($value, $this->_makeGetFromDifferentThread($id_long));

    }

    function testProperSerializing()
    {
        $obj = new lmbObject();
        $obj->set('foo', 'wow');

        $this->cache->set($id = $this->_getUniqueId('testProperSerializing'), $obj);

        $this->assertEquals($obj, $this->cache->get($id));
    }

    function testObjectClone()
    {
        $value = 'bar';

        $obj = new lmbObject();
        $obj->set('foo', $value);

        $this->cache->set($id = $this->_getUniqueId('testObjectClone'), $obj);

        $obj->set('foo', 'new value');

        $cached_obj = $this->cache->get($id);
        $this->assertInstanceOf(lmbObject::class, $cached_obj);
        $this->assertEquals($value, $cached_obj->get('foo'));
    }

    function testWithPrefix_NotIntercepting()
    {
        $dsn = $this->dsn;
        if (!is_object($dsn))
            $dsn = new lmbUri($dsn);

        $cache = lmbCacheFactory::createConnection($dsn);

        $dsn_with_prefix = $dsn->withQueryItem('prefix', 'foo');
        $cache_with_prefix = lmbCacheFactory::createConnection($dsn_with_prefix);

        $id = $this->_getUniqueId('testWithPrefix_NotIntercepting');
        $cache->set($id, 42);
        $cache_with_prefix->set($id, 24);

        $this->assertEquals(42, $cache->get($id));
    }

    function testIncrementAndDecrement()
    {
        $key = $this->_getUniqueId('testIncrementAndDecrement');

        $this->assertFalse($this->cache->increment($key));

        $this->cache->set($key . '1', "string");
        $this->assertEquals(1, $this->cache->increment($key . '1'));

        $this->cache->set($key . '2', 0);
        $this->assertEquals(1, $this->cache->increment($key . '2'));

        $this->cache->set($key . '3', 1);
        $this->cache->increment($key . '3', 10);
        $this->assertEquals(11, $this->cache->get($key . '3'));

        $this->cache->set($key . '4', 11);
        $this->cache->decrement($key . '4', 1);
        $this->assertEquals(10, $this->cache->get($key . '4'));

        $this->cache->set($key . '5', 11);
        $this->cache->decrement($key . '5', 100);
        $this->assertEquals(0, $this->cache->get($key . '5'));
    }

    function testSafeIncrement()
    {
        $key = $this->_getUniqueId('testSafeIncrement');
        $this->assertEquals(1, $this->cache->safeIncrement($key));
    }

    function testSafeDecrement()
    {
        $key = $this->_getUniqueId('testSafeDecrement');
        $this->assertEquals(0, $this->cache->safeDecrement($key));
        $this->assertFalse(null === $this->cache->get($key));
    }

    function testLock()
    {
        $this->assertTrue($this->cache->lock($id = $this->_getUniqueId('testLock')));
        $this->assertFalse($this->cache->lock($id));
    }

    function testUnlock()
    {
        $this->assertTrue($this->cache->lock($id = $this->_getUniqueId('testUnlock')));
        $this->cache->unlock($id);
        $this->assertTrue($this->cache->lock($id));
    }

    protected function _makeGetFromDifferentThread($id)
    {
        return $this->_makeCallFromDifferentThread('get', array($id));
    }

    protected function _makeCallFromDifferentThread($method, $arguments)
    {
        $filename = lmb_var_dir() . '/diff_thread.php';
        $cur_file_dir = dirname(__FILE__);
        $include_path = get_include_path();
        $cur_process_dir = getcwd();
        $autoload_file = realpath($cur_file_dir . '/../../../../vendor/autoload.php');

        $conf_path = (string)realpath($cur_file_dir . '/../settings');
        $var_dir = (string)lmbEnv::get('LIMB_VAR_DIR', '');

        $args = array();
        foreach ($arguments as $argument)
            $args[] = var_export($argument, true);

        // The child process must NOT run .setup.php: it would re-create the var
        // dir and re-load the DB fixture, wiping the cache written by the parent.
        $code = '<?php' . PHP_EOL;
        $code .= 'ob_start();' . PHP_EOL;
        $code .= 'chdir(' . var_export($cur_process_dir, true) . ');' . PHP_EOL;
        $code .= 'set_include_path(' . var_export($include_path, true) . ');' . PHP_EOL;
        $code .= 'require_once(' . var_export($autoload_file, true) . ');' . PHP_EOL;
        $code .= '\\limb\\core\\src\\lmbEnv::set(\'LIMB_CONF_INCLUDE_PATH\', ' . var_export($conf_path, true) . ');' . PHP_EOL;
        $code .= '\\limb\\core\\src\\lmbEnv::set(\'LIMB_VAR_DIR\', ' . var_export($var_dir, true) . ');' . PHP_EOL;
        $code .= '\\limb\\toolkit\\src\\lmbToolkit::merge(new \\limb\\log\\src\\toolkit\\lmbLogTools());' . PHP_EOL;
        $code .= '\\limb\\toolkit\\src\\lmbToolkit::merge(new \\limb\\dbal\\src\\toolkit\\lmbDbTools());' . PHP_EOL;
        $code .= '$cache = \\limb\\cache2\\src\\lmbCacheFactory::createConnection(' . var_export((string)$this->dsn, true) . ');' . PHP_EOL;
        $code .= 'ob_end_clean();' . PHP_EOL;
        $code .= 'echo serialize($cache->' . $method . '(' . implode(', ', $args) . '));' . PHP_EOL;

        file_put_contents($filename, $code);
        $result = shell_exec('"' . PHP_BINARY . '" ' . $filename);
        return unserialize($result);
    }

    function _getCachedValues()
    {
        return array(
            NULL,
            'some value',
            array('some value'),
            new CacheableFooBarClass(),
        );
    }
}
