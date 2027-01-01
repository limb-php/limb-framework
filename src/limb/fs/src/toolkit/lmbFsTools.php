<?php
/*
 * Limb PHP Framework
 *
 * @license    LGPL http://www.gnu.org/copyleft/lesser.html
 */

namespace limb\fs\src\toolkit;

use limb\core\src\lmbEnv;
use limb\toolkit\src\lmbAbstractTools;
use limb\fs\src\lmbFileLocator;
use limb\fs\src\lmbCachingFileLocator;
use limb\fs\src\lmbIncludePathFileLocations;
use limb\fs\src\exception\lmbFileNotFoundException;

/**
 * class lmbFsTools.
 *
 * @package fs
 * @version $Id$
 */
class lmbFsTools extends lmbAbstractTools
{
    protected $file_locators = array();

    function findFileByAlias($alias, $paths, $locator_name = null, $find_all = false)
    {
        $locator = $this->toolkit->getFileLocator($paths, $locator_name);

        if ($find_all)
            return $locator->locateAll($alias);
        else
            return $locator->locate($alias);
    }

    function tryFindFileByAlias($alias, $paths, $locator_name = null)
    {
        try {
            $file = $this->findFileByAlias($alias, $paths, $locator_name);
        } catch (lmbFileNotFoundException $e) {
            return null;
        }
        return $file;
    }

    function getFileLocator($paths, $locator_name = null): lmbFileLocator
    {
        $paths_key = is_array($paths) ? implode(';', $paths) : (string)$paths;

        if (!$locator_name)
            $cache_key = md5($paths_key);
        else
            $cache_key = $locator_name . '_' . md5($paths_key);

        if (isset($this->file_locators[$cache_key]))
            return $this->file_locators[$cache_key];

        if (is_array($paths))
            $file_locations = new lmbIncludePathFileLocations($paths);
        else
            $file_locations = new lmbIncludePathFileLocations(explode(';', $paths));

        if (lmbEnv::has('LIMB_VAR_DIR') && ('devel' != lmbEnv::get('LIMB_APP_MODE')))
            $locator = new lmbCachingFileLocator(new lmbFileLocator($file_locations),
                lmbEnv::get('LIMB_VAR_DIR') . '/locators/',
                $cache_key);
        else
            $locator = new lmbFileLocator($file_locations);

        $this->file_locators[$cache_key] = $locator;
        return $locator;
    }
}
