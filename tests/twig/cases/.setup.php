<?php

use limb\core\src\lmbEnv;

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/macro/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/net/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/view/toolkit.inc.php');

require_once(dirname(__FILE__) . '/../../core/common.inc.php');

lmb_tests_register_conf_path('twig', dirname(__FILE__) . '/settings;settings');

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var/twig/');
