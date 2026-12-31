<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\cms\cases\Actions;

use PHPUnit\Framework\TestCase;
use limb\cms\src\Actions\ForgotPasswordEmailAction;
use limb\core\src\lmbEnv;

require_once(dirname(__FILE__) . '/../.setup.php');

class ForgotPasswordEmailActionTest extends TestCase
{
    private array $server_backup = [];

    protected function setUp(): void
    {
        $this->server_backup = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server_backup;
        \limb\core\src\lmbEnv::remove('APP_BASE_URL');
    }

    function testBuildApproveUrlUsesConfiguredBaseUrl()
    {
        lmbEnv::set('APP_BASE_URL', 'https://example.com/');

        $url = ForgotPasswordEmailAction::buildApproveUrl('abc123');

        $this->assertSame('https://example.com/user/approve/abc123', $url);
    }

    function testBuildApproveUrlDoesNotTrustHostHeader()
    {
        lmbEnv::remove('APP_BASE_URL');
        $_SERVER['HTTP_HOST'] = 'evil.example';
        $_SERVER['SERVER_NAME'] = 'good.example';
        $_SERVER['HTTPS'] = 'on';

        $url = ForgotPasswordEmailAction::buildApproveUrl('abc123');

        $this->assertStringNotContainsString('evil.example', $url);
        $this->assertStringContainsString('good.example', $url);
    }
}
