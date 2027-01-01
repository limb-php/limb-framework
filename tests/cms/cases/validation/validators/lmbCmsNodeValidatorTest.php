<?php

namespace tests\cms\cases\validation\validators;

use tests\cms\cases\lmbCmsTestCase;
use limb\cms\src\validation\CmsNodeValidator;
use limb\cms\src\model\lmbCmsNode;

class lmbCmsNodeValidatorTest extends lmbCmsTestCase
{
    protected $tables_to_cleanup = array('lmb_cms_node');

    function testValidCreate()
    {
        $validator = new CmsNodeValidator(lmbCmsNode::class);
        $validator->validate(array('title' => 'T', 'identifier' => 'node1'), true);
        $this->assertTrue($validator->isValid());
    }

    function testMissingTitle()
    {
        $validator = new CmsNodeValidator(lmbCmsNode::class);
        $validator->validate(array('title' => '', 'identifier' => 'node1'), true);
        $this->assertFalse($validator->isValid());
    }
}
