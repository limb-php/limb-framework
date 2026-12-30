<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\i18n\src\charset;

// This class is based on Harry Fuecks' phputf8 library code(http://sourceforge.net/projects/phputf8)

/**
 * class lmbUTF8IconvDriver.
 *
 * @package i18n
 * @version $Id: lmbUTF8IconvDriver.php 7486 2009-01-26 19:13:20Z
 */
class lmbUTF8IconvDriver extends lmbUTF8BaseDriver
{
    function _strlen($string)
    {
        return iconv_strlen($string, 'utf-8');
    }

    function _strpos($str, $search, $offset = null)
    {
        return iconv_strpos($str, $search, (int)$offset, 'utf-8');
    }

    function _strrpos($str, $search, $offset = null)
    {
        if (is_null($offset))
            return iconv_strrpos($str, $search, 'utf-8');

        //mb_strrpos doesn't support offset! :(
        return parent::_strrpos($str, $search, (int)$offset);
    }

    function _substr($str, $offset, $length = null)
    {
        if (is_null($length))
            return iconv_substr($str, (int)$offset, iconv_strlen($str, 'utf-8'), 'utf-8');

        return iconv_substr($str, (int)$offset, (int)$length, 'utf-8');
    }
}
