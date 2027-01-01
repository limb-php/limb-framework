<?php

namespace tests\cms\cases\validation\validators;

use tests\cms\cases\lmbCmsTestCase;
use limb\cms\src\validation\CmsTextBlockValidator;
use limb\cms\src\model\lmbCmsTextBlock;

class lmbCmsTextBlockValidatorTest extends lmbCmsTestCase
{
    protected $tables_to_cleanup = array('lmb_cms_text_block');

    function testValidCreate()
    {
        $validator = new CmsTextBlockValidator(lmbCmsTextBlock::class);
        $validator->validate(array('identifier' => 'b1', 'content' => 'c'), true);
        $this->assertTrue($validator->isValid());
    }

    function testMissingContent()
    {
        $validator = new CmsTextBlockValidator(lmbCmsTextBlock::class);
        $validator->validate(array('identifier' => 'b1', 'content' => ''), true);
        $this->assertFalse($validator->isValid());
    }
}
