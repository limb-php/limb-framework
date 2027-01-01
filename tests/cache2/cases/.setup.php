<?php

use limb\core\src\lmbEnv;
use limb\toolkit\src\lmbToolkit;

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/session/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/cache2/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/log/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../core/common.inc.php');
require_once(dirname(__FILE__) . '/../../dbal/common.inc.php');

lmb_tests_register_conf_path('cache2', dirname(__FILE__) . '/settings;settings');

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var/cache2');

//lmbToolkit::instance()->setDefaultDbDSN(lmbToolkit::instance()->getDbDSNByName('pgsql_dsn'));

lmbToolkit::instance()->setDefaultDbDSN(lmbToolkit::instance()->getDbDSNByName('mysql_dsn'));

lmb_tests_init_db_dsn('mysql_dsn');

lmb_tests_setup_db(dirname(__FILE__) . '/.fixture/init_tests.');
