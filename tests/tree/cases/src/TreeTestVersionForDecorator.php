<?php

namespace tests\tree\cases\src;

use limb\tree\src\lmbTreeDecorator;

class TreeTestVersionForDecorator extends lmbTreeDecorator
{
    function initTree() { return $this->tree->initTree(); }
    function isNode($node) { return $this->tree->isNode($node); }
    function getNode($node) { return $this->tree->getNode($node); }
    function getRootNode() { return $this->tree->getRootNode(); }
    function getParent($node) { return $this->tree->getParent($node); }
    function getParents($node) { return $this->tree->getParents($node); }
    function getSiblings($node) { return $this->tree->getSiblings($node); }
    function getChildren($node, $depth = 1) { return $this->tree->getChildren($node, $depth); }
    function getChildrenAll($node) { return $this->tree->getChildrenAll($node); }
    function countChildren($node, $depth = 1) { return $this->tree->countChildren($node, $depth); }
    function countChildrenAll($node) { return $this->tree->countChildrenAll($node); }
    function createNode($parent_node, $values) { return $this->tree->createNode($parent_node, $values); }
    function deleteNode($node) { return $this->tree->deleteNode($node); }
    function deleteAll() { return $this->tree->deleteAll(); }
    function updateNode($node, $values, $internal = false) { return $this->tree->updateNode($node, $values, $internal); }
    function moveNode($source_node, $target_node) { return $this->tree->moveNode($source_node, $target_node); }
    function getNodesByIds($ids) { return $this->tree->getNodesByIds($ids); }
    function getNodeByPath($path) { return $this->tree->getNodeByPath($path); }
    function getPathToNode($node) { return $this->tree->getPathToNode($node); }
}
