<?php

namespace tests\cache2\cases;

use limb\cache2\src\lmbCacheLogAggregator;
use limb\cache2\src\logs\lmbCacheLogAggregator as LogsCacheLogAggregator;
use limb\core\src\lmbEnv;
use limb\fs\src\lmbFs;
use PHPUnit\Framework\TestCase;

class lmbCacheLogAggregatorTest extends TestCase
{
    protected string $var_dir;
    protected ?string $old_var_dir;

    protected function setUp(): void
    {
        $this->old_var_dir = lmbEnv::get('LIMB_VAR_DIR');
        $this->var_dir = dirname(__FILE__) . '/../../../var/cache2-log-aggregator-' . bin2hex(random_bytes(5)) . '/';
        lmbEnv::set('LIMB_VAR_DIR', $this->var_dir);
        $this->assertTrue(mkdir($this->var_dir, 0777, true) || is_dir($this->var_dir));
    }

    protected function tearDown(): void
    {
        lmbFs::rm($this->var_dir);

        if ($this->old_var_dir === null)
            lmbEnv::remove('LIMB_VAR_DIR');
        else
            lmbEnv::set('LIMB_VAR_DIR', $this->old_var_dir);
    }

    public function testAggregatesHitAndMissCountsWithoutShell(): void
    {
        $expected = [
            'default' => ['hits_count' => 2, 'misses_count' => 1],
            'other' => ['misses_count' => 1],
        ];

        foreach ([lmbCacheLogAggregator::class, LogsCacheLogAggregator::class] as $aggregator_class) {
            $log_file = $this->var_dir . md5($aggregator_class) . '.log';
            file_put_contents($log_file, "hit default\nmiss default\nhit default\nmiss other\n\nmalformed\n");

            $aggregator = new $aggregator_class($log_file);

            $this->assertSame($expected, $aggregator->aggregate());
            $this->assertFileDoesNotExist($log_file);
        }
    }
}
