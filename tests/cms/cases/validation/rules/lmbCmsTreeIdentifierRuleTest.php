<?php

namespace tests\cms\cases\validation\rules;

use limb\validation\src\lmbErrorList;
use tests\cms\cases\lmbCmsTestCase;
use limb\cms\src\validation\rule\CmsTreeIdentifierRule;
use limb\cms\src\model\lmbCmsDocument;

class lmbCmsTreeIdentifierRuleTest extends lmbCmsTestCase
{
    protected $tables_to_cleanup = array('lmb_cms_document');

    function testDuplicateIdentifierAmongSiblings()
    {
        $saved = $this->_createDocument('doc');

        $rule = new CmsTreeIdentifierRule('identifier', lmbCmsDocument::class);
        $error_list = new lmbErrorList();
        $rule->validate(array('identifier' => 'doc', 'parent_id' => $saved->getParentId(), 'id' => null), $error_list);

        $this->assertFalse($error_list->isValid());
    }

    function testUniqueIdentifierPasses()
    {
        $saved = $this->_createDocument('doc');

        $rule = new CmsTreeIdentifierRule('identifier', lmbCmsDocument::class);
        $error_list = new lmbErrorList();
        $rule->validate(array('identifier' => 'other', 'parent_id' => $saved->getParentId(), 'id' => null), $error_list);

        $this->assertTrue($error_list->isValid());
    }

    function testIgnoresSelfOnUpdate()
    {
        $saved = $this->_createDocument('doc');

        $rule = new CmsTreeIdentifierRule('identifier', lmbCmsDocument::class);
        $error_list = new lmbErrorList();
        $rule->validate(array('identifier' => 'doc', 'parent_id' => $saved->getParentId(), 'id' => $saved->getId()), $error_list);

        $this->assertTrue($error_list->isValid());
    }

    function testInvalidIdentifierFormat()
    {
        $rule = new CmsTreeIdentifierRule('identifier', lmbCmsDocument::class);
        $error_list = new lmbErrorList();
        $rule->validate(array('identifier' => 'bad identifier!', 'parent_id' => 1, 'id' => null), $error_list);

        $this->assertFalse($error_list->isValid());
    }
}
