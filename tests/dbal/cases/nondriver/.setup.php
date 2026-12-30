<?php

use limb\toolkit\src\lmbToolkit;

$dsn_name = getenv('LIMB_TEST_DSN_NAME') ?: 'mysql_dsn';

lmbToolkit::instance()->setDefaultDbDSN(lmbToolkit::instance()->getDbDSNByName($dsn_name));

lmb_tests_setup_db(dirname(__FILE__) . '/.fixture/init_tests.');
