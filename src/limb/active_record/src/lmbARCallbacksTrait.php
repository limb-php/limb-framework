<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\active_record\src;

use limb\core\src\lmbDelegate;

/**
 * Event/callback registration and dispatch, extracted from lmbActiveRecord.
 *
 * Keeps the public registerCallback()/registerOn*Callback()/registerGlobal*()
 * API and the protected $_listeners / $_global_listeners state exactly as they
 * were on lmbActiveRecord, so subclasses and callers are unaffected.
 *
 * The ON_* event-type constants stay on lmbActiveRecord (trait constants
 * require PHP 8.2, while the framework targets PHP >= 8.1).
 */
trait lmbARCallbacksTrait
{
    /**
     * @var array global event listeners which receive events from ALL lmbActiveRecord instances
     */
    protected static $_global_listeners = [];

    /**
     * @var array event listeners attached to the concrete object instance
     */
    protected $_listeners = array();

    /**
     *  Registers instance listener of specified type
     * @param integer $type callback type
     * @param object|array $callback callback object
     */
    function registerCallback($type, $callback)
    {
        if (is_array($callback) && count($callback) === 1)
            $callback = reset($callback);

        $this->_listeners[$type][] = lmbDelegate::objectify($callback);
    }

    function registerOnBeforeSaveCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_BEFORE_SAVE, $args);
    }

    function registerOnAfterSaveCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_AFTER_SAVE, $args);
    }

    function registerOnBeforeUpdateCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_BEFORE_UPDATE, $args);
    }

    function registerOnUpdateCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_UPDATE, $args);
    }

    function registerOnAfterUpdateCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_AFTER_UPDATE, $args);
    }

    function registerOnBeforeCreateCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_BEFORE_CREATE, $args);
    }

    function registerOnCreateCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_CREATE, $args);
    }

    function registerOnAfterCreateCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_AFTER_CREATE, $args);
    }

    function registerOnBeforeDestroyCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_BEFORE_DESTROY, $args);
    }

    function registerOnAfterDestroyCallback($callback)
    {
        $args = func_get_args();
        $this->registerCallback(self::ON_AFTER_DESTROY, $args);
    }

    /**
     *  Registers global listener of specified type
     * @param integer $type callback type
     * @param object|array $callback callback object
     */
    static function registerGlobalCallback($type, $callback)
    {
        if (is_array($callback) && count($callback) === 1)
            $callback = reset($callback);

        self::$_global_listeners[$type][] = lmbDelegate::objectify($callback);
    }

    static function registerGlobalOnBeforeSaveCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_BEFORE_SAVE, $args);
    }

    static function registerGlobalOnAfterSaveCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_AFTER_SAVE, $args);
    }

    static function registerGlobalOnBeforeUpdateCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_BEFORE_UPDATE, $args);
    }

    static function registerGlobalOnUpdateCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_UPDATE, $args);
    }

    static function registerGlobalOnAfterUpdateCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_AFTER_UPDATE, $args);
    }

    static function registerGlobalOnBeforeCreateCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_BEFORE_CREATE, $args);
    }

    static function registerGlobalOnCreateCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_CREATE, $args);
    }

    static function registerGlobalOnAfterCreateCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_AFTER_CREATE, $args);
    }

    static function registerGlobalOnBeforeDestroyCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_BEFORE_DESTROY, $args);
    }

    static function registerGlobalOnAfterDestroyCallback($callback)
    {
        $args = func_get_args();
        self::registerGlobalCallback(self::ON_AFTER_DESTROY, $args);
    }

    protected function _invokeListeners($type)
    {
        if (isset($this->_listeners[$type]))
            lmbDelegate::invokeAll($this->_listeners[$type], array($this));

        if (isset(self::$_global_listeners[$type]))
            lmbDelegate::invokeAll(self::$_global_listeners[$type], array($this));
    }
}
