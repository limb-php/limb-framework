<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\active_record\src;

/**
 * class lmbARMetaInfoStorage.
 *
 * @package active_record
 * @version $Id: lmbARMetaInfoStorage.php 7783 2024-04-13
 */
class lmbARMetaInfoStorage
{
    protected static $_metas = [];

    static function getDbMetaInfo($table_name, $conn): lmbARMetaInfo
    {
        $key = $table_name . '#' . self::_getConnectionKey($conn);

        if (isset(self::$_metas[$key]))
            return self::$_metas[$key];

        return self::$_metas[$key] = new lmbARMetaInfo($table_name, $conn);
    }

    protected static function _getConnectionKey($conn): string
    {
        if (is_object($conn) && method_exists($conn, 'getDsnString') && ($dsn = $conn->getDsnString()))
            return 'dsn:' . $dsn;

        return is_object($conn) ? 'obj:' . spl_object_id($conn) : 'default';
    }

    static function clearCache(): void
    {
        self::$_metas = [];
    }
}
