<?php

namespace limb\session\src;

class lmbSessionNativeStorageInitializer implements lmbSessionStorageInitializerInterface
{
    static function init($options = []): lmbSessionStorageInterface
    {
        $lifetime = isset($options['lifetime']) ? (int)$options['lifetime'] : null;
        $save_path = !empty($options['save_path']) ? (string)$options['save_path'] : null;

        return new lmbSessionNativeStorage($lifetime, $save_path);
    }
}
