<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\cms\cases\Helper;

use PHPUnit\Framework\TestCase;
use limb\cms\src\Helper\SecurityHelper;

require_once(dirname(__FILE__) . '/../.setup.php');

class SecurityHelperTest extends TestCase
{
    function testHashPasswordAndVerify()
    {
        $hash = SecurityHelper::hashPassword('secret-password');

        $this->assertTrue(SecurityHelper::verifyPassword('secret-password', $hash));
        $this->assertFalse(SecurityHelper::verifyPassword('wrong-password', $hash));
    }

    function testHashPasswordProducesModernHash()
    {
        $hash = SecurityHelper::hashPassword('secret-password');

        $this->assertTrue(SecurityHelper::isModernHash($hash));
        $this->assertFalse(SecurityHelper::needsRehash($hash));
    }

    function testLegacyPbkdf2HashNeedsRehash()
    {
        $legacy = SecurityHelper::cryptPassword('secret', 1);

        $this->assertFalse(SecurityHelper::isModernHash($legacy));
        $this->assertTrue(SecurityHelper::needsRehash($legacy));
    }

    function testGenerateTokenIsCspRng()
    {
        $token = SecurityHelper::generateToken();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
        $this->assertNotSame($token, SecurityHelper::generateToken());
    }

    function testGeneratePasswordIsCspRng()
    {
        $password = SecurityHelper::generatePassword();

        $this->assertSame(12, strlen($password));
        $this->assertMatchesRegularExpression('/^[a-zA-Z]+$/', $password);
        $this->assertNotSame($password, SecurityHelper::generatePassword());
    }

    function testHashToken()
    {
        $token = SecurityHelper::generateToken();
        $hash = SecurityHelper::hashToken($token);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $hash);
        $this->assertSame($hash, SecurityHelper::hashToken($token));
    }
}
