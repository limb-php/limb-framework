<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\dbal\src\drivers\mysql;

use limb\dbal\src\drivers\lmbDbBaseLexer;

/**
 * class lmbMysqlLexer
 *
 * @package dbal
 * @version $Id$
 */
class lmbMysqlLexer extends lmbDbBaseLexer
{
    function getInsertOnDuplicateQueryTemplate()
    {
        return 'INSERT INTO %table% (%fields%) VALUES (%values%) ON DUPLICATE KEY UPDATE %new_values%';
    }
}
