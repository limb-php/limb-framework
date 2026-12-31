<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\cms\cases\model;

use PHPUnit\Framework\TestCase;
use limb\cms\src\Helper\SecurityHelper;
use limb\toolkit\src\lmbToolkit;

require_once(dirname(__FILE__) . '/../.setup.php');

class lmbCmsUserTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        \lmb_tests_init_db_dsn();
        \lmb_tests_setup_db(dirname(__FILE__) . '/../.fixture/init_tests.');
    }

    function testIsPasswordCorrectWithLegacyPbkdf2Hash()
    {
        $user = lmbToolkit::instance()->getUserRepository()->findById(1);

        $this->assertTrue($user->isPasswordCorrect('secret'));
        $this->assertFalse($user->isPasswordCorrect('wrong'));
    }

    function testNeedsPasswordRehashForLegacyHash()
    {
        $user = lmbToolkit::instance()->getUserRepository()->findById(1);

        $this->assertTrue($user->needsPasswordRehash());
    }

    function testIsPasswordCorrectWithModernHash()
    {
        $user = lmbToolkit::instance()->getUserRepository()->findById(1);
        $user->set('hashed_password', SecurityHelper::hashPassword('modern-pass'));

        $this->assertTrue($user->isPasswordCorrect('modern-pass'));
        $this->assertFalse($user->isPasswordCorrect('wrong'));
        $this->assertFalse($user->needsPasswordRehash());
    }
}
