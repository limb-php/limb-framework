<?php

namespace limb\cms\src\Actions;

use limb\core\src\lmbEnv;
use limb\mail\src\lmbMailer;
use limb\view\src\lmbMacroView;

class ForgotPasswordEmailAction
{
    static function do($user, string $token)
    {
        $template = new lmbMacroView('user/forgot_password_email.txt');
        $template->set('user', $user);
        $template->set('approve_password_url', self::buildApproveUrl($token));
        $email_body = $template->render();

        $mailer = new lmbMailer();
        $mailer->sendPlainMail($user->getEmail(), lmbEnv::get('ADMIN_EMAIL', "no_reply@bit-cms.com"), "Password recovery", $email_body);
    }

    /**
     * Builds an absolute password-reset URL from a trusted base URL, never from
     * the client-controlled Host header.
     */
    static function buildApproveUrl(string $token): string
    {
        $base_url = rtrim((string)lmbEnv::get('APP_BASE_URL'), '/');

        if ($base_url === '') {
            // Fallback: SERVER_NAME comes from the web-server vhost config, not
            // the Host header, so it cannot be spoofed by the client.
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
            $base_url = $scheme . '://' . $host;
        }

        return $base_url . '/user/approve/' . rawurlencode($token);
    }
}
