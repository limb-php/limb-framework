<?php

use limb\fs\src\lmbFs;

if (!function_exists('lmb_tests_init_var_dir')) {
    function lmb_tests_init_var_dir($value, $verbose = false): void
    {
        if (file_exists($value))
            lmbFs::rm($value);
        lmbFs::mkdir($value);
        $real = realpath($value) . DIRECTORY_SEPARATOR;
        lmb_var_dir($real);

        if ($verbose)
            echo "INFO: Var dir sets to {$real}\n";
    }
}

if (!function_exists('lmb_tests_register_conf_path')) {
    function lmb_tests_register_conf_path($package, $path): void
    {
        $GLOBALS['__limb_conf_paths'][$package] = $path;
        \limb\core\src\lmbEnv::set('LIMB_CONF_INCLUDE_PATH', $path);
    }
}

if (!function_exists('lmb_tests_reset_conf_path')) {
    function lmb_tests_reset_conf_path($package): void
    {
        if (isset($GLOBALS['__limb_conf_paths'][$package]))
            \limb\core\src\lmbEnv::set('LIMB_CONF_INCLUDE_PATH', $GLOBALS['__limb_conf_paths'][$package]);
    }
}

if (!function_exists('lmb_tests_reset_conf_path_for_caller')) {
    function lmb_tests_reset_conf_path_for_caller(): void
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 8);
        foreach ($trace as $frame) {
            $file = str_replace('\\', '/', $frame['file'] ?? '');
            if (preg_match('#/tests/([^/]+)/cases/#', $file, $m)) {
                lmb_tests_reset_conf_path($m[1]);
                return;
            }
        }
    }
}
