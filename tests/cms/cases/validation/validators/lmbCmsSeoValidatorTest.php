<?php

namespace tests\cms\cases\validation\validators;

use tests\cms\cases\lmbCmsTestCase;
use limb\cms\src\validation\CmsSeoValidator;
use limb\cms\src\model\lmbCmsSeo;

class lmbCmsSeoValidatorTest extends lmbCmsTestCase
{
    protected $tables_to_cleanup = array('lmb_cms_seo');

    function testValidCreate()
    {
        $validator = new CmsSeoValidator(lmbCmsSeo::class);
        $validator->validate(array('title' => 'T', 'url' => '/new'), true);
        $this->assertTrue($validator->isValid());
    }

    function testDuplicateUrlOnCreate()
    {
        $existing = new lmbCmsSeo();
        $existing->setTitle('T');
        $existing->setUrl('/foo');
        $existing->setDescription('d');
        $existing->setKeywords('k');
        $existing->save();

        $validator = new CmsSeoValidator(lmbCmsSeo::class);
        $validator->validate(array('title' => 'T2', 'url' => '/foo'), true);
        $this->assertFalse($validator->isValid());
    }

    function testUpdateIgnoresOwnUrl()
    {
        $existing = new lmbCmsSeo();
        $existing->setTitle('T');
        $existing->setUrl('/foo');
        $existing->setDescription('d');
        $existing->setKeywords('k');
        $existing->save();

        $validator = new CmsSeoValidator(lmbCmsSeo::class);
        $validator->ignore($existing);
        $validator->validate(array('title' => 'T', 'url' => '/foo'), false);
        $this->assertTrue($validator->isValid());
    }
}
