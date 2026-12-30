<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\core\src;

use limb\core\src\exception\lmbException;

//idea is based on MockGenerator class from SimpleTest test suite

/**
 * class lmbDecorator.
 *
 * @package core
 * @version $Id$
 */
class lmbDecorator
{
    static private $history = array();

    static function generate($decoratee_class, $decorator_class = null, $events_handler = null)
    {
        $decoratee_class = ltrim((string)$decoratee_class, '\\');

        if ($decorator_class == null)
            $decorator_class = $decoratee_class . 'Decorator';

        $decorator_class = ltrim((string)$decorator_class, '\\');

        if (!self::_isValidClassName($decorator_class))
            throw new lmbException("Invalid decorator class name '$decorator_class'");

        if (!class_exists($decoratee_class) && !interface_exists($decoratee_class))
            throw new lmbException("Decoratee class or interface '$decoratee_class' not found");

        if (isset(self::$history[$decorator_class]))
            return false;

        if (class_exists($decorator_class, false))
            throw new lmbException("Could not generate decorator '$decorator_class' for '$decoratee_class' since there is already conflicting class with the same name");

        if ($events_handler == null)
            $events_handler = new lmbDecoratorGeneratorDefaultEventsHandler();

        // A decorator must be a real subclass of an arbitrary class with the
        // original method signatures. PHP has no API to declare such a class
        // without eval/include, so generated identifiers are validated and
        // the trusted events handler supplies the method bodies.
        try {
            eval(self::_createClassCode($decoratee_class, $decorator_class, $events_handler));
        } catch (\Throwable $e) {
            throw new lmbException("Could not generate decorator '$decorator_class' for '$decoratee_class': " . $e->getMessage());
        }

        if (!class_exists($decorator_class, false))
            throw new lmbException("Could not generate decorator '$decorator_class'");

        self::$history[$decorator_class] = 1;
        return true;
    }

    static private function _createClassCode($decoratee_class, $decorator_class, $events_handler)
    {
        $decoratee_reflection = new \ReflectionClass($decoratee_class);
        if ($decoratee_reflection->isInterface())
            $relation = "implements";
        else
            $relation = "extends";

        $decoratee_class = '\\' . ltrim($decoratee_reflection->getName(), '\\');

        $namespace = '';
        $short_decorator_class = $decorator_class;
        if (($namespace_pos = strrpos($decorator_class, '\\')) !== false) {
            $namespace = substr($decorator_class, 0, $namespace_pos);
            $short_decorator_class = substr($decorator_class, $namespace_pos + 1);
        }

        $code = "";

        if ($namespace !== '')
            $code .= 'namespace ' . $namespace . ';' . PHP_EOL;

        //if( $decoratee_reflection->inNamespace() )
        //$code .= "use " . $decoratee_reflection->getNamespaceName() . ";";

        $code .= "class " . $short_decorator_class . " " . $relation . " " . $decoratee_class . " {" . PHP_EOL;

        $code .= $events_handler->onDeclareProperties() . PHP_EOL;
        $code .= "    function __construct() {" . PHP_EOL;

        //dealing with proxied class' public properties
        foreach ($decoratee_reflection->getProperties() as $property) {
            if ($property->isPublic())
                $code .= 'unset($this->' . $property->getName() . ");" . PHP_EOL;
        }

        $code .= "        \$args = func_get_args();" . PHP_EOL;
        $code .= $events_handler->onConstructor() . PHP_EOL;
        $code .= "    }" . PHP_EOL;
        $code .= self::_createHandlerCode($decoratee_class, $decorator_class, $events_handler) . PHP_EOL;
        $code .= "}" . PHP_EOL;
        //var_dump("<pre>". $code . "</pre>"); exit();
        return $code;
    }

    static private function _createHandlerCode($decoratee_class, $decorator_class, $events_handler)
    {
        $code = '';
        $methods = lmbReflectionHelper::getOverridableMethods($decoratee_class);
        foreach ($methods as $method) {
            if (self::_isSkipMethod($method))
                continue;

            $code .= "    " . lmbReflectionHelper::getSignature($decoratee_class, $method) . " {" . PHP_EOL;
            $code .= "        \$args = func_get_args();" . PHP_EOL;
            $code .= $events_handler->onMethod($method) . PHP_EOL;
            $code .= "    }" . PHP_EOL;
        }
        $code .= $events_handler->onExtra();
        return $code;
    }

    static private function _isSkipMethod($method)
    {
        return in_array(strtolower($method), array('__construct', '__destruct', '__clone'));
    }

    static private function _isValidClassName($class_name): bool
    {
        if ($class_name === '')
            return false;

        foreach (explode('\\', $class_name) as $segment) {
            if ($segment === '' || preg_match('/^[A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*$/', $segment) !== 1)
                return false;
        }

        return true;
    }
}
