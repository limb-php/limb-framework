<?php

namespace limb\optimization\src\validation;

use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbValidator;

class MetaDataValidator extends BaseARValidator
{
    protected function _createValidator(): lmbValidator
    {
        $validator = parent::_createValidator();

        $validator->addRequiredRule('type');
        $validator->addRequiredRule('object_id');

        return $validator;
    }
}
