<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\active_record\cases;

use limb\active_record\src\lmbActiveRecord;
use tests\active_record\cases\src\BCContractTestObject;

require_once(dirname(__FILE__) . '/init.inc.php');

/**
 * Backward-compatibility contract for lmbActiveRecord.
 *
 * Locks the surface a refactor must preserve:
 *   - lifecycle hook invocation order (create / update / destroy),
 *   - the event-callback registration API,
 *   - legacy direct access to protected state (subclass style).
 *
 * Every test here MUST stay green throughout the god-class split.
 */
class lmbActiveRecordBCContractTest extends lmbARBaseTestCase
{
    protected $tables_to_cleanup = ['test_one_table_object'];

    public $callback_calls = [];

    function recordBeforeSave($obj) { $this->callback_calls[] = 'before_save'; }
    function recordAfterSave($obj) { $this->callback_calls[] = 'after_save'; }

    function testCreateLifecycleHookOrder()
    {
        $object = new BCContractTestObject();
        $object->setContent('x');
        $object->save();

        $this->assertEquals(
            ['before_save', 'before_create', 'validate', 'save', 'create', 'after_create', 'after_save'],
            $object->events
        );
    }

    function testUpdateLifecycleHookOrder()
    {
        $object = new BCContractTestObject();
        $object->setContent('x');
        $object->save();

        $object->events = [];
        $object->setContent('y');
        $object->save();

        $this->assertEquals(
            ['before_save', 'before_update', 'validate', 'save', 'update', 'after_update', 'after_save'],
            $object->events
        );
    }

    function testDestroyLifecycleHookOrder()
    {
        $object = new BCContractTestObject();
        $object->setContent('x');
        $object->save();

        $object->events = [];
        $object->destroy();

        $this->assertEquals(['before_destroy', 'after_destroy'], $object->events);
    }

    function testInstanceCallbacksAreInvoked()
    {
        $object = new BCContractTestObject();
        $object->setContent('x');

        $this->callback_calls = [];
        $object->registerOnBeforeSaveCallback($this, 'recordBeforeSave');
        $object->registerOnAfterSaveCallback($this, 'recordAfterSave');

        $object->save();

        $this->assertEquals(['before_save', 'after_save'], $this->callback_calls);
    }

    function testRegisterCallbackByEventConstant()
    {
        $object = new BCContractTestObject();
        $object->setContent('x');

        $calls = [];
        $object->registerCallback(lmbActiveRecord::ON_AFTER_SAVE, function () use (&$calls) { $calls[] = 'after_save'; });

        $object->save();

        $this->assertEquals(['after_save'], $calls);
    }

    function testLegacyDirectAccessToProtectedStateStillWorks()
    {
        $object = new BCContractTestObject();

        $check = $object->legacyDirectAccessCheck();

        $this->assertEquals('id', $check['primary_key']);
        $this->assertTrue($check['has_legacy_items_relation']);
    }
}
