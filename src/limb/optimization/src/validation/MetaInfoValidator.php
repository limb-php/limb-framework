<?php

namespace limb\optimization\src\validation;

use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbValidator;
use limb\cms\src\validation\rule\CmsUniqueFieldRule;
use limb\optimization\src\model\MetaInfo;

class MetaInfoValidator extends BaseARValidator
{
    protected function _createValidator(): lmbValidator
    {
        $validator = parent::_createValidator();

        $validator->addRequiredRule('url');
        $validator->addRule(new CmsUniqueFieldRule('url', MetaInfo::class, $this->ignore, '"Url" должен быть уникальным'));
        $validator->addRequiredRule('title');

        return $validator;
    }
}
