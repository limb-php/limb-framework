<?php

use limb\core\src\lmbEnv;

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/i18n/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../core/common.inc.php');
require_once(dirname(__FILE__) . '/../../dbal/common.inc.php');
require_once(dirname(__FILE__) . '/init.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/dbal/toolkit.inc.php');

lmb_tests_register_conf_path('active_record', dirname(__FILE__) . '/settings;settings');

$LIMB_TRANSLATIONS_INCLUDE_PATH = lmbEnv::get('LIMB_TRANSLATIONS_INCLUDE_PATH', 'i18n/translations;limb/*/i18n/translations');
lmbEnv::set('LIMB_TRANSLATIONS_INCLUDE_PATH', dirname(__FILE__) . '/i18n/translations;' . dirname(__FILE__) . '/../../../src/limb/validation/i18n/translations;' . $LIMB_TRANSLATIONS_INCLUDE_PATH);

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var/active_record/');
