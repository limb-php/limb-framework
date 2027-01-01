<?php

namespace limb\cms\src\validation;

use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbValidator;
use limb\cms\src\validation\rule\CmsTextBlockUniqueFieldRule;
use limb\cms\src\model\lmbCmsTextBlock;

class CmsTextBlockValidator extends BaseARValidator
{
    protected function _createValidator(): lmbValidator
    {
        $validator = parent::_createValidator();

        $validator->addRequiredRule('identifier', 'Field "Identifier" is required');
        $validator->addRequiredRule('content', 'Field "Content" is required');
        $validator->addRule(new CmsTextBlockUniqueFieldRule('identifier', lmbCmsTextBlock::class, $this->ignore, 'Field "Identifier" already exists'));

        return $validator;
    }
}
