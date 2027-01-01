<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\cms\cases\Controllers;

use PHPUnit\Framework\TestCase;
use limb\cms\src\Controllers\Admin\SeoController;
use limb\cms\src\Controllers\Admin\TextBlockController;
use limb\cms\src\Controllers\Admin\DocumentController;
use limb\cms\src\Controllers\Admin\UserController;
use limb\cms\src\validation\CmsSeoValidator;
use limb\cms\src\validation\CmsTextBlockValidator;
use limb\cms\src\validation\CmsDocumentValidator;
use limb\cms\src\validation\lmbUserLoginFormValidator;

class lmbAdminControllersValidatorsTest extends TestCase
{
    private function getValidatorClass($controller_class): string
    {
        $ref = new \ReflectionClass($controller_class);
        $prop = $ref->getProperty('_validator_class');
        $prop->setAccessible(true);

        return $prop->getDefaultValue();
    }

    function testSeoControllerUsesCmsSeoValidator()
    {
        $this->assertEquals(CmsSeoValidator::class, $this->getValidatorClass(SeoController::class));
    }

    function testTextBlockControllerUsesCmsTextBlockValidator()
    {
        $this->assertEquals(CmsTextBlockValidator::class, $this->getValidatorClass(TextBlockController::class));
    }

    function testDocumentControllerUsesCmsDocumentValidator()
    {
        $this->assertEquals(CmsDocumentValidator::class, $this->getValidatorClass(DocumentController::class));
    }

    function testUserControllerUsesUserLoginFormValidator()
    {
        $this->assertEquals(lmbUserLoginFormValidator::class, $this->getValidatorClass(UserController::class));
    }
}
