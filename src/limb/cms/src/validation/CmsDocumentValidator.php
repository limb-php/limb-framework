<?php

namespace limb\cms\src\validation;

use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbValidator;
use limb\cms\src\validation\rule\TreeIdentifierRule;

class CmsDocumentValidator extends BaseARValidator
{
    protected function _createValidator(): lmbValidator
    {
        $validator = parent::_createValidator();

        $validator->addRequiredRule('title', 'Field "Title" is required');
        $validator->addRequiredRule('content', 'Field "Content" is required');
        $validator->addRequiredRule('identifier', 'Field "Identifier" is required');
        $validator->addRule(new TreeIdentifierRule('identifier'));

        return $validator;
    }
}
