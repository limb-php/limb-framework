<?php

namespace tests\active_record\cases\src;

/**
 * Fixture that throws from _onCreate() on demand, used to reproduce the
 * "_is_being_saved is never reset after a failed save" bug.
 */
class ThrowingOnCreateTestObject extends TestOneTableObject
{
    public $throw_on_create = false;

    protected function _onCreate()
    {
        if ($this->throw_on_create)
            throw new \RuntimeException('simulated failure during create');
    }
}
