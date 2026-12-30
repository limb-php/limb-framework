<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\dbal\src\drivers\sqlite;

use limb\dbal\src\drivers\lmbDbBaseLexer;

/**
 * class lmbSqliteLexer
 *
 * @package dbal
 * @version $Id$
 */
class lmbSqliteLexer extends lmbDbBaseLexer
{
    function getInsertOnDuplicateQueryTemplate()
    {
        return 'INSERT INTO %table% (%fields%) VALUES (%values%) ON CONFLICT (%primary_key_name%) DO UPDATE SET %new_values%';
    }
}
