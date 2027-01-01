<?php

namespace limb\cms\src\Controllers\Admin;

use limb\cms\src\model\lmbCmsSeo;
use limb\cms\src\validation\CmsSeoValidator;

class SeoController extends lmbAdminObjectController
{
    protected $_object_class_name = lmbCmsSeo::class;
    protected $_validator_class = CmsSeoValidator::class;
}
