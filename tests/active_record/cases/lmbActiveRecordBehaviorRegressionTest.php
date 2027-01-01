<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\active_record\cases;

use limb\active_record\src\exception\lmbARException;
use limb\dbal\src\criteria\lmbSQLFieldCriteria;
use tests\active_record\cases\src\TestOneTableObject;
use tests\active_record\cases\src\ThrowingOnCreateTestObject;

require_once(dirname(__FILE__) . '/init.inc.php');

/**
 * Regression tests for known lmbActiveRecord bugs.
 *
 * Tests annotated "@todo fix" are INTENTIONALLY RED: they document the bug and
 * must be turned green by the corresponding fix (kept separate from the
 * BC-contract suite so the refactor itself can stay green throughout).
 */
class lmbActiveRecordBehaviorRegressionTest extends lmbARBaseTestCase
{
    protected $tables_to_cleanup = ['test_one_table_object', 'course_for_test', 'lecture_for_test'];

    /**
     * @todo fix: lmbARRelationCollection::setCriteria() writes to an undeclared
     *       dynamic property $this->criteria instead of $this->default_params['criteria'],
     *       so the criteria is never applied by find().
     */
    function testRelationSetCriteriaFiltersFind()
    {
        $course = $this->creator->createCourse();
        $foo = $this->creator->createLecture($course, null, 'foo_lecture');
        $bar = $this->creator->createLecture($course, null, 'bar_lecture');

        $lectures = $course->getLectures();
        $lectures->setCriteria(new lmbSQLFieldCriteria('title', 'foo_lecture'));

        $ids = [];
        foreach ($lectures->find() as $lecture)
            $ids[] = $lecture->getId();

        $this->assertEquals([$foo->getId()], $ids);
    }

    /**
     * @todo fix: lmbActiveRecord::_doSave() does not reset $_is_being_saved in the
     *       catch block, so after a failed save the object is permanently stuck and
     *       every later save() silently returns null.
     */
    function testSaveCanBeRetriedAfterFailedCreate()
    {
        $object = new ThrowingOnCreateTestObject();
        $object->setContent('x');
        $object->throw_on_create = true;

        try {
            $object->save();
            $this->fail('Expected an exception during create');
        } catch (\Throwable $e) {
            // expected
        }

        $object->throw_on_create = false;
        $object->setContent('y');

        $id = $object->save();

        $this->assertNotNull($id);
        $this->assertNotNull($object->getId());
    }

    /**
     * @todo fix: registerOn*Callback() wraps its arguments in func_get_args(), so a
     *       single closure becomes [Closure] which lmbDelegate::isValid() rejects
     *       with "Invalid callback". The 2-arg [object, method] form works, the
     *       natural single-closure form does not.
     */
    function testRegisterOnCallbackAcceptsClosure()
    {
        $object = new \tests\active_record\cases\src\BCContractTestObject();
        $object->setContent('x');

        $calls = [];
        $object->registerOnAfterSaveCallback(function () use (&$calls) { $calls[] = 'after_save'; });

        $object->save();

        $this->assertEquals(['after_save'], $calls);
    }

    function testIncIncrementsField()
    {
        $object = new TestOneTableObject();
        $object->setOrdr(10);
        $object->save();

        $object->inc('ordr', 5);

        $this->assertEquals(15, $object->getOrdr());

        $reloaded = new TestOneTableObject($object->getId());
        $this->assertEquals(15, $reloaded->getOrdr());
    }

    function testIncRejectsUnknownField()
    {
        $object = new TestOneTableObject();
        $object->setContent('x');
        $object->save();

        $this->expectException(lmbARException::class);
        $object->inc('nonexistent_field', 5);
    }

    function testIncNeutralizesNonNumericAmount()
    {
        $object = new TestOneTableObject();
        $object->setOrdr(10);
        $object->save();

        $object->inc('ordr', '5 OR 1=1');

        $this->assertEquals(15, $object->getOrdr());
    }
}
