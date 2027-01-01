<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\web_app\cases\plain\request;

require_once dirname(__FILE__) . '/../../init.inc.php';

use limb\net\src\lmbHttpRequest;
use limb\session\src\lmbFakeSession;
use limb\toolkit\src\lmbToolkit;
use PHPUnit\Framework\TestCase;
use tests\web_app\cases\plain\src\lmbWebApplicationSandbox2;

class lmbErrorHandlerTest extends TestCase
{
    protected $toolkit;

    function setUp(): void
    {
        \lmb_tests_reset_conf_path('web_app');
        $this->toolkit = lmbToolkit::save();
        $this->toolkit->setRoutes(null);
    }

    function tearDown(): void
    {
        lmbToolkit::restore();
    }

    function testPerformAppWithException()
    {
        $_ENV['LIMB_APP_MODE'] = 'production';

        $toolkit = lmbToolkit::instance();
        $toolkit->setSession(new lmbFakeSession());

        $request = new lmbHttpRequest('https://localhost/tests/testing/exception');

        $app = new lmbWebApplicationSandbox2();
        $response = $app->process($request);

        $this->assertEquals('180', $response->getBody()->getSize());
        $this->assertEquals('500', $response->getStatusCode());
    }

    function testPerformAppWithFatalError()
    {
        $_ENV['LIMB_APP_MODE'] = 'devel';

        $toolkit = lmbToolkit::instance();
        $toolkit->setSession(new lmbFakeSession());

        $request = new lmbHttpRequest('https://localhost/tests/fatal_error/display');

        $app = new lmbWebApplicationSandbox2();
        $response = $app->process($request);

        $this->assertMatchesRegularExpression('*syntax error, unexpected identifier*', $response->getBody());
        $this->assertEquals('500', $response->getStatusCode());
    }

//    function testPerformAppWithMemoryLimit()
//    {
//        $_ENV['LIMB_APP_MODE'] = 'production';
//
//        $toolkit = lmbToolkit::instance();
//        $toolkit->setSession(new lmbFakeSession());
//
//        $request = new lmbHttpRequest('https://localhost/tests/testing/memory_limit');
//
//        $app = new lmbWebApplicationSandbox2();
//        $response = $app->process($request);
//
//        $this->assertMatchesRegularExpression('*500 Server Error.*', $response->getBody());
//        $this->assertEquals('180', $response->getBody()->getSize());
//        $this->assertEquals('500', $response->getStatusCode());
//    }
}
