<?php

use limb\core\src\lmbEnv;
use limb\toolkit\src\lmbToolkit;
use limb\view\src\lmbMacroView;
use limb\view\src\lmbTwigView;
use limb\web_app\src\toolkit\lmbWebAppTools;
use limb\cms\src\toolkit\lmbCmsTools;

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../core/common.inc.php');
require_once(dirname(__FILE__) . '/../../dbal/common.inc.php');

lmb_tests_register_conf_path('cms', dirname(__FILE__) . '/settings;' . dirname(__FILE__) . '/../../../src/limb/cms/settings;settings');

lmbToolkit::merge(new lmbWebAppTools());
lmbToolkit::merge(new lmbCmsTools());

lmbToolkit::instance()->setSupportedViewTypes([
    '.phtml' => lmbMacroView::class,
    '.twig' => lmbTwigView::class
]);

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var/cms');

lmb_tests_init_db_dsn();

lmb_tests_setup_db(dirname(__FILE__) . '/.fixture/init_tests.');
