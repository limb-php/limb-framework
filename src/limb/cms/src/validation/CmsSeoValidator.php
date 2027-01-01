<?php

namespace limb\cms\src\validation;

use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbValidator;
use limb\cms\src\validation\rule\CmsUniqueFieldRule;
use limb\cms\src\model\lmbCmsSeo;

class CmsSeoValidator extends BaseARValidator
{
    protected function _createValidator(): lmbValidator
    {
        $validator = parent::_createValidator();

        $validator->addRequiredRule('title', 'Field "Title" is required');
        $validator->addRequiredRule('url', 'Field "Url" is required');
        $validator->addRule(new CmsUniqueFieldRule('url', lmbCmsSeo::class, $this->ignore, 'Field "Url" must be unique'));

        return $validator;
    }
}
