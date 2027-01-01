<?php

use limb\core\src\lmbEnv;

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../core/common.inc.php');
require_once(dirname(__FILE__) . '/../../dbal/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/net/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/dbal/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/session/toolkit.inc.php');

lmbEnv::set('LIMB_CONTROLLERS_INCLUDE_PATH', 'bit-cms/*/tests/src/controller;bit-cms/*/src/controller;limb/*/src/controller');

lmbEnv::set('BASE_PROJECT_HOST', 'project_for_test.com');
lmbEnv::set('MAX_ID_VALUE', 2147483648);

lmb_tests_register_conf_path('cron', dirname(__FILE__) . '/settings;settings');

$_SERVER['REQUEST_URI'] = '/test.php';
$_SERVER['REQUEST_METHOD'] = 'GET';

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var/cron');

require_once(dirname(__FILE__) . '/.setup.php');
