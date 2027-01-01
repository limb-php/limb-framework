<?php
/*
* Limb PHP Framework
*
* @license    LGPL http://www.gnu.org/copyleft/lesser.html
*/

namespace tests\view\cases\toolkit;

require_once (dirname(__FILE__) . '/../init.inc.php');

use limb\fs\src\lmbFs;
use limb\toolkit\src\lmbToolkit;
use limb\view\src\lmbPHPView;
use limb\view\src\lmbTwigView;
use limb\view\src\lmbMacroView;
use PHPUnit\Framework\TestCase;
use limb\core\src\lmbEnv;

class lmbViewToolsTest extends TestCase
{

    function testSupportedViewExtensions()
    {
        $toolkit = lmbToolkit::instance();
        $toolkit->setSupportedViewTypes([
            '.twig' => lmbTwigView::class,
            '.php' => lmbPHPView::class,
            '.phtml' => lmbMacroView::class,
        ]);

        $exts = $toolkit->getSupportedViewExtensions();

        $this->assertEquals(['.twig', '.php', '.phtml'], $exts);
    }

    function testLocateTemplateByAlias()
    {
        $dst_file = lmbEnv::get('LIMB_VAR_DIR') . '/index/view.php';
        lmbFs::cp(__DIR__ . '/../template/index/view.php', $dst_file);

        $toolkit = lmbToolkit::instance();
        $toolkit->setSupportedViewTypes(['.php' => lmbPHPView::class]);

        $filepath = $toolkit->locateTemplateByAlias('index/view.php', lmbPHPView::class);
        $this->assertEquals(lmbFs::normalizePath($dst_file), lmbFs::normalizePath($filepath));

        lmbFs::rm($dst_file);
    }

    function testCreateViewByTemplate()
    {
        $dst_file = lmbEnv::get('LIMB_VAR_DIR') . '/index/view.php';
        lmbFs::cp(__DIR__ . '/../template/index/view.php', $dst_file);

        $toolkit = lmbToolkit::instance();

        $view = $toolkit->createViewByTemplate('index/view.php');
        $toolkit->setSupportedViewTypes(['.php' => lmbPHPView::class]);

        $this->assertEquals('Hello World!', $view->render());
    }

}
