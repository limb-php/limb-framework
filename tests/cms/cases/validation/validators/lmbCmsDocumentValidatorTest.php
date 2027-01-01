<?php

namespace tests\cms\cases\validation\validators;

use tests\cms\cases\lmbCmsTestCase;
use limb\cms\src\validation\CmsDocumentValidator;
use limb\cms\src\model\lmbCmsDocument;

class lmbCmsDocumentValidatorTest extends lmbCmsTestCase
{
    function testValidCreate()
    {
        $validator = new CmsDocumentValidator(lmbCmsDocument::class);
        $validator->validate(array('title' => 'T', 'content' => 'c', 'identifier' => 'doc1'), true);
        $this->assertTrue($validator->isValid());
    }

    function testMissingTitle()
    {
        $validator = new CmsDocumentValidator(lmbCmsDocument::class);
        $validator->validate(array('title' => '', 'content' => 'c', 'identifier' => 'doc1'), true);
        $this->assertFalse($validator->isValid());
    }
}
