<?php

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../core/common.inc.php');
require_once(dirname(__FILE__) . '/../common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/dbal/toolkit.inc.php');

use limb\core\src\lmbEnv;
use Psr\Log\LogLevel;

lmb_tests_register_conf_path('dbal', dirname(__FILE__) . '/settings;settings');

lmbEnv::set('LIMB_LOG_LEVEL', LogLevel::DEBUG);

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var/dbal/');
