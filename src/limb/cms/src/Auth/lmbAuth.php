<?php

namespace limb\cms\src\Auth;

use limb\toolkit\src\lmbToolkit;

class lmbAuth
{
    static function getSession(): AuthSessionInterface
    {
        return lmbToolkit::instance()->getCmsAuthSession();
    }

    static function loginCredentials($login, $password): bool
    {
        $user_provider = lmbToolkit::instance()->getUserRepository();
        $user_session = self::getSession();

        $user = $user_provider->findBylogin($login);
        if ($user && $user->isPasswordCorrect($password)) {
            if ($user->needsPasswordRehash()) {
                $user->setPassword($password);
                $user->saveSkipValidation();
            }

            return $user_session->login($user);
        }

        $user_session->logout();
        return false;
    }

    static function login($user): bool
    {
        $user_session = self::getSession();

        return $user_session->login($user);
    }

    static function logout(): void
    {
        self::getSession()->logout();
    }
}
