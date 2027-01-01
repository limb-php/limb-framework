<?php

namespace tests\active_record\cases\src;

use limb\active_record\src\lmbActiveRecord;

/**
 * BC-contract fixture: locks the surface that a future refactor of
 * lmbActiveRecord (the "god class" split) must keep intact.
 *
 * - lifecycle hooks are overridden and record their invocation order;
 * - a legacy direct-property relation definition ($this->_has_many[...] = ...)
 *   and direct reads of protected state ($this->_primary_key_name) are exercised,
 *   mirroring what cachedActiveRecord and the docs' legacy style rely on.
 */
class BCContractTestObject extends lmbActiveRecord
{
    protected $_db_table_name = 'test_one_table_object';

    /** @var string[] lifecycle events in invocation order */
    public $events = [];

    protected function _defineRelations()
    {
        // legacy direct-property relation definition (documented in
        // docs/active_record/ru/active_record/more_on_relations.md) must keep working
        $this->_has_many['legacy_items'] = [
            'field' => 'course_id',
            'class' => LectureForTestObject::class,
        ];
    }

    /**
     * Exercises the legacy direct access to protected state that third-party
     * subclasses rely on (see cachedActiveRecord for a real-world example).
     */
    public function legacyDirectAccessCheck(): array
    {
        return [
            'primary_key' => $this->_primary_key_name,
            'has_legacy_items_relation' => isset($this->_has_many['legacy_items']),
        ];
    }

    protected function _onBeforeSave()    { $this->events[] = 'before_save'; }
    protected function _onSave()          { $this->events[] = 'save'; }
    protected function _onAfterSave()     { $this->events[] = 'after_save'; }
    protected function _onBeforeCreate()  { $this->events[] = 'before_create'; }
    protected function _onCreate()        { $this->events[] = 'create'; }
    protected function _onAfterCreate()   { $this->events[] = 'after_create'; }
    protected function _onBeforeUpdate()  { $this->events[] = 'before_update'; }
    protected function _onUpdate()        { $this->events[] = 'update'; }
    protected function _onAfterUpdate()   { $this->events[] = 'after_update'; }
    protected function _onBeforeDestroy() { $this->events[] = 'before_destroy'; }
    protected function _onAfterDestroy()  { $this->events[] = 'after_destroy'; }
    protected function _onValidate()      { $this->events[] = 'validate'; }
}
