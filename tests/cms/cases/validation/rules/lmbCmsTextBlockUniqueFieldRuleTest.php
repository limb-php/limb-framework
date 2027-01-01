<?php

namespace tests\cms\cases\validation\rules;

use limb\validation\src\lmbErrorList;
use tests\cms\cases\lmbCmsTestCase;
use limb\cms\src\validation\rule\CmsTextBlockUniqueFieldRule;
use limb\cms\src\model\lmbCmsTextBlock;

class lmbCmsTextBlockUniqueFieldRuleTest extends lmbCmsTestCase
{
    protected $tables_to_cleanup = array('lmb_cms_text_block');

    function testConstructWithClassNameString()
    {
        // was a bug: get_class($text_block) threw a TypeError for a string class name
        $rule = new CmsTextBlockUniqueFieldRule('identifier', lmbCmsTextBlock::class);
        $this->assertInstanceOf(CmsTextBlockUniqueFieldRule::class, $rule);
    }

    function testDuplicateIdentifierDetected()
    {
        $block = new lmbCmsTextBlock();
        $block->setIdentifier('existing');
        $block->setContent('c');
        $block->save();

        $rule = new CmsTextBlockUniqueFieldRule('identifier', lmbCmsTextBlock::class, new lmbCmsTextBlock());
        $error_list = new lmbErrorList();
        $rule->validate(array('identifier' => 'existing'), $error_list);

        $this->assertFalse($error_list->isValid());
    }

    function testUniqueIdentifierPasses()
    {
        $block = new lmbCmsTextBlock();
        $block->setIdentifier('existing');
        $block->setContent('c');
        $block->save();

        $rule = new CmsTextBlockUniqueFieldRule('identifier', lmbCmsTextBlock::class, new lmbCmsTextBlock());
        $error_list = new lmbErrorList();
        $rule->validate(array('identifier' => 'other'), $error_list);

        $this->assertTrue($error_list->isValid());
    }
}
