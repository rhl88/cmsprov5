<?php

namespace App\Apps\Unilogin;

use App\Services\HookManager;

class Hooks
{
    public function register(): void
    {
        $hookManager = app(HookManager::class);

        if ($hookManager) {
            $hookManager->registerAction('user.after_login', function ($user) {
                app(\App\Apps\Unilogin\Services\SessionService::class)->create(
                    $user->id,
                    'password'
                );
                app(\App\Apps\Unilogin\Services\LoginLogService::class)->logSuccess(
                    $user->id,
                    'password'
                );
            }, 10, 'unilogin');

            $hookManager->registerAction('user.before_logout', function ($user) {
                app(\App\Apps\Unilogin\Services\SessionService::class)->invalidateAll(
                    $user->id
                );
            }, 10, 'unilogin');

            $hookManager->registerAction('user.after_register', function ($user) {
                app(\App\Apps\Unilogin\Services\LoginLogService::class)->logSuccess(
                    $user->id,
                    'register'
                );
            }, 10, 'unilogin');
        }
    }
}
