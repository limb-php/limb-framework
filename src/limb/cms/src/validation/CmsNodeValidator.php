<?php

namespace limb\cms\src\validation;

use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbValidator;
use limb\cms\src\validation\rule\CmsTreeIdentifierRule;

class CmsNodeValidator extends BaseARValidator
{
    protected function _createValidator(): lmbValidator
    {
        $validator = parent::_createValidator();

        $validator->addRequiredRule('title');
        $validator->addRequiredRule('identifier');
        $validator->addRule(new CmsTreeIdentifierRule('identifier'));

        return $validator;
    }
}
