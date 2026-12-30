<?php

namespace limb\cache2\src\logs;

use limb\core\src\lmbEnv;
use limb\cache2\src\lmbCacheLog;
use limb\core\src\exception\lmbException;

class lmbCacheLogAggregator
{
    protected $log_file;

    function __construct($log_file)
    {
        $this->log_file = $log_file;
    }

    function aggregate()
    {
        $tmp_dir = lmbEnv::get('LIMB_VAR_DIR') ?: sys_get_temp_dir();
        $new_name = tempnam($tmp_dir, 'cache_log_aggregator');

        if ($new_name === false || !@rename($this->log_file, $new_name)) {
            if ($new_name !== false)
                @unlink($new_name);

            throw new lmbException('Can\'t move file', array('source' => $this->log_file, 'destination' => $new_name));
        }

        $info = array();

        try {
            $handle = @fopen($new_name, 'r');
            if ($handle === false)
                throw new lmbException('Can\'t open cache log file', array('file' => $new_name));

            try {
                while (($line = fgets($handle)) !== false) {
                    $parts = preg_split('/\s+/', trim($line), 2);
                    if (count($parts) < 2 || $parts[1] === '')
                        continue;

                    list($result, $cache_name) = $parts;

                    if (!isset($info[$cache_name]))
                        $info[$cache_name] = array();

                    if (lmbCacheLog::PREFIX_HIT === $result) {
                        $info[$cache_name]['hits_count'] = ($info[$cache_name]['hits_count'] ?? 0) + 1;
                    } elseif (lmbCacheLog::PREFIX_MISS === $result) {
                        $info[$cache_name]['misses_count'] = ($info[$cache_name]['misses_count'] ?? 0) + 1;
                    }
                }
            } finally {
                fclose($handle);
            }
        } finally {
            @unlink($new_name);
        }

        return $info;
    }
}
