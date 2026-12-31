<?php

namespace limb\cms\src\Controllers;

use limb\cms\src\Actions\ForgotPasswordEmailAction;
use limb\cms\src\Auth\lmbAuth;
use limb\cms\src\Helper\SecurityHelper;
use limb\web_app\src\Controllers\LmbController;
use limb\cms\src\model\lmbCmsUser;
use limb\active_record\src\lmbActiveRecord;

class UserController extends LmbController
{
    function doForgotPassword($request)
    {
        if (!$request->hasPost())
            return;

        if (!$user = lmbActiveRecord::findFirst(lmbCmsUser::class, array('email = ?', $request->get('email')))){
            $this->flashError("Пользователь с таким значением email не найден", array('Field' => 'email'));
            return;
        }

        $this->useForm('password_form');

        if (!$this->error_list->isEmpty())
            return;

        $password = SecurityHelper::generatePassword();
        $token = SecurityHelper::generateToken();

        $user->setNewPassword($password);
        $user->setGeneratedPassword(SecurityHelper::hashPassword($password));
        $user->setResetToken(SecurityHelper::hashToken($token));
        $user->setResetTokenExpire(time() + SecurityHelper::RESET_TOKEN_TTL);
        $user->saveSkipValidation();

        ForgotPasswordEmailAction::do($user, $token);

        $this->flash("New password was sent to your e-mail");
        return $this->redirect('/user/login');
    }

    function doApprove($request)
    {
        $token = (string)$request->get('id');

        if ($token === '') {
            $this->flashAndRedirect('Вы прошли по неверной ссылке! Убедитесь, что она соответствует ссылке в отправленном вам письме', '/user/forgot_password');
            return;
        }

        $criteria = array(
            'reset_token = ? AND reset_token_expire > ?',
            SecurityHelper::hashToken($token),
            time()
        );

        if (!$user = lmbCmsUser::findFirst($criteria)) {
            $this->flashAndRedirect('Вы прошли по неверной ссылке! Убедитесь, что она соответствует ссылке в отправленном вам письме', '/user/forgot_password');
            return;
        }

        $user->setHashedPassword($user->getGeneratedPassword());
        $user->setGeneratedPassword('');
        $user->setResetToken('');
        $user->setResetTokenExpire(0);
        $user->saveSkipValidation();

        $this->flash('New password is applied');
        $this->redirect('/user/login');
    }

    function doLogin($request)
    {
        if ($request->hasPost()) {
            $login = $request->get('login');
            $password = $request->get('password');

            if ( lmbAuth::loginCredentials($login, $password) ) {
                if (!$redirect_url = urldecode($request->get('redirect')))
                    $redirect_url = '/';

                return response()
                    ->redirect($redirect_url);
            } else {
                $this->flashError("Wrong login or password");
            }
        }
    }

    function doLogout()
    {
        lmbAuth::logout();

        response()
            ->redirect('/');
    }
}
