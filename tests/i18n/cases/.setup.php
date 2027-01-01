<?php

use limb\core\src\lmbEnv;

$LIMB_LOCALE_INCLUDE_PATH = lmbEnv::get('LIMB_LOCALE_INCLUDE_PATH', 'i18n/locale;limb/i18n/i18n/locale');
$LIMB_TRANSLATIONS_INCLUDE_PATH = lmbEnv::get('LIMB_TRANSLATIONS_INCLUDE_PATH', 'i18n/translations;limb/*/i18n/translations');

lmbEnv::set('LIMB_LOCALE_INCLUDE_PATH', 'i18n/locale;../src/limb/i18n/i18n/locale;' . $LIMB_LOCALE_INCLUDE_PATH);
lmbEnv::set('LIMB_TRANSLATIONS_INCLUDE_PATH', 'i18n/translations;../src/limb/i18n/i18n/translations;' . $LIMB_TRANSLATIONS_INCLUDE_PATH);

require_once(dirname(__FILE__) . '/../../../src/limb/core/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/i18n/common.inc.php');
require_once(dirname(__FILE__) . '/../../../src/limb/i18n/toolkit.inc.php');
require_once(dirname(__FILE__) . '/../../core/common.inc.php');

lmb_tests_init_var_dir(dirname(__FILE__) . '/../../../var');
