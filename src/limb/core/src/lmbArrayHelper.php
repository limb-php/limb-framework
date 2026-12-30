<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\core\src;

/**
 * class lmbArrayHelper.
 *
 * @package core
 * @version $Id$
 */
class lmbArrayHelper
{
    static function map($map_array, $src_array, &$dest_array)
    {
        foreach ($map_array as $src => $dest)
            if (isset($src_array[$src]))
                $dest_array[$dest] = $src_array[$src];
    }

    /**
     * Run a map over each of the items in the array.
     *
     * @param array $array
     * @param callable $callback
     * @return array
     */
    public static function mapCallback(array $array, callable $callback)
    {
        $keys = array_keys($array);

        try {
            $items = array_map($callback, $array, $keys);
        } catch (\ArgumentCountError $ex) {
            $items = array_map($callback, $array);
        }

        return array_combine($keys, $items);
    }

    static function arrayMerge($a1, $a2)//we need at least two args and we specify them explicitly
    {
        $args = func_get_args();
        $res = $a1;
        for ($i = 1; $i < sizeof($args); $i++)
            $res = self::_arrayMerge($res, $args[$i]);
        return $res;
    }

    static function _arrayMerge($a1, $a2)
    {
        $n = $a1;
        foreach ($a2 as $k => $v)
            if (is_array($v) && isset($n[$k]) && is_array($n[$k]))
                $n[$k] = self::_arrayMerge($n[$k], $v);
            else
                $n[$k] = $v;
        return $n;
    }

    static function explode($pairs_delim, $values_delim, $string)
    {
        $res = array();
        foreach (explode($pairs_delim, $string) as $pair) {
            list($key, $value) = explode($values_delim, $pair);
            $res[$key] = $value;
        }
        return $res;
    }

    static function & arrayGet($arr_def, &$res_array, $default_value = '')
    {
        if ($size = sizeof($arr_def)) {
            $key = array_shift($arr_def);

            if (is_array($res_array) && isset($res_array[$key]))
                if ($size > 1)
                    return lmbArrayHelper::arrayGet($arr_def, $res_array[$key]);
                elseif ($size == 1)
                    return $res_array[$key];
        }

        return $default_value;
    }

    static function arraySet($arr_def, &$res_array, $value)
    {
        if ($size = sizeof($arr_def)) {
            $key = array_shift($arr_def);

            if ($size > 1) {
                if (!isset($res_array[$key]))
                    $res_array[$key] = array();

                lmbArrayHelper::arraySet($arr_def, $res_array[$key], $value);
            } elseif ($size == 1)
                $res_array[$key] = $value;
        }
    }

    static function getColumnValues($column_name, $array)
    {
        $result = array();
        foreach ($array as $item)
            $result[] = lmbArrayHelper::getProperty($item, $column_name);

        return $result;
    }

    static function getMaxColumnValue($column_name, $array, &$index)
    {
        $index = 0;

        if (!$values = lmbArrayHelper::getColumnValues($column_name, $array))
            return false;

        $max = max($values);
        $index = array_search($max, $values);
        return $max;
    }

    static function getMinColumnValue($column_name, $array, &$index)
    {
        $index = 0;

        if (!$values = lmbArrayHelper::getColumnValues($column_name, $array))
            return false;

        $min = min($values);
        $index = array_search($min, $values);
        return $min;
    }

    static function toFlatArray($array, &$result, $prefix = '')
    {
        foreach ($array as $key => $value) {
            $string_key = ($prefix) ? '[' . $key . ']' : $key;

            if (is_array($value))
                lmbArrayHelper::toFlatArray($value, $result, $prefix . $string_key);
            else
                $result[$prefix . $string_key] = $value;
        }
    }

    static function arrayMapRecursive($in_func, &$in_array)
    {
        foreach (array_keys($in_array) as $key) {
            $value =& $in_array[$key];

            if (is_array($value))
                lmbArrayHelper::arrayMapRecursive($in_func, $value);
            else
                $value = call_user_func_array($in_func, array($value));
        }
        return $in_array;
    }

    //e.g, $sort_params = array('field1' => 'DESC', 'field2' => 'ASC')
    static function sortArray(&$array, $sort_params, $preserve_keys = true): bool
    {
        $array_mod = array();
        foreach ($array as $key => $value)
            $array_mod['_' . $key] = $value;

        $i = 0;
        foreach ($sort_params as $name => $sort_type) {
            $i++;
            foreach ($array_mod as $row_key => $row) {
                if (is_object($row))
                    $sort_values[$i][] = $row->get($name);
                else
                    $sort_values[$i][] = $row[$name];
            }

            if ($sort_type == 'DESC')
                $sort_args[$i] = SORT_DESC;
            else
                $sort_args[$i] = SORT_ASC;
        }

        if ($i === 1) {
            array_multisort($sort_values[1], $sort_args[1], $array_mod);
        } elseif ($i === 2) {
            array_multisort($sort_values[1], $sort_args[1], $sort_values[2], $sort_args[2], $array_mod);
        } else {
            $multi_sort_args = array();
            for ($j = 1; $j <= $i; $j++) {
                $multi_sort_args[] = &$sort_values[$j];
                $multi_sort_args[] = $sort_args[$j];
            }
            $multi_sort_args[] = &$array_mod;

            call_user_func_array('array_multisort', $multi_sort_args);
        }

        $array = array();
        foreach ($array_mod as $key => $value) {
            if ($preserve_keys)
                $array[substr($key, 1)] = $value;
            else
                $array[] = $value;
        }

        return true;
    }

    static function getProperty($item, $property_path)
    {
        if (is_object($item)) {
            $separated = explode(".", $property_path);
            if (empty($separated))
                return $item[$property_path];

            $result = $item;
            foreach ($separated as $s) {
                $result = $result[$s];
            }
            return $result;
        } else {
            return $item[$property_path];
        }
    }
}
