<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace tests\tree\cases;

use limb\tree\src\lmbMPTree;
use limb\tree\src\lmbTreeInterface;
use tests\tree\cases\src\TreeTestVersionForDecorator;

require_once(dirname(__FILE__) . '/init.inc.php');

class lmbTreeDecoratorTest extends lmbTreeTestBaseCase
{
    protected $node_table = 'test_materialized_path_tree';

    function _createTreeImp(): lmbTreeInterface
    {
        $tree = new lmbMPTree($this->node_table, $this->conn,
            array('id' => 'id', 'parent_id' => 'p_parent_id',
                'level' => 'p_level', 'identifier' => 'p_identifier',
                'path' => 'p_path'));

        return new TreeTestVersionForDecorator($tree);
    }

    function _cleanUp()
    {
        $this->db->delete($this->node_table);
    }
}
