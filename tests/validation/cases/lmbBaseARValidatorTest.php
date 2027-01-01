<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\validation\cases;

use PHPUnit\Framework\TestCase;
use limb\validation\src\BaseARValidator;
use limb\validation\src\lmbErrorList;
use limb\validation\src\lmbValidator;

class lmbBaseARValidatorTest extends TestCase
{
    function testValidateResetsData()
    {
        $validator = new TestARValidator('SomeModel');

        $validator->validate(array('name' => 'a', 'extra' => 'x'), true);
        $this->assertEquals(array('name' => 'a', 'extra' => 'x'), $validator->last_data);

        // data is reset between validate() calls — stale 'extra' must not leak
        $validator->validate(array('name' => 'b'), true);
        $this->assertEquals(array('name' => 'b'), $validator->last_data);
    }

    function testExternalErrorListIsPreservedAndReceivesErrors()
    {
        $error_list = new lmbErrorList();

        $validator = new TestARValidator('SomeModel', $error_list);
        $validator->validate(array('name' => ''), true);

        $this->assertSame($error_list, $validator->getErrorList());
        $this->assertFalse($error_list->isValid());
    }
}

class TestARValidator extends BaseARValidator
{
    public $last_data;

    protected function _createValidator(): lmbValidator
    {
        $this->last_data = $this->data;

        $validator = parent::_createValidator();
        $validator->addRequiredRule('name', 'Name is required');

        return $validator;
    }
}
