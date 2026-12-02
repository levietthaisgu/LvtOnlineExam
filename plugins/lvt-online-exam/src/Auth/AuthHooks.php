<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use WP_Error;
use WP_User;

/**
 * Login guards and last-login tracking for teachers.
 */
final class AuthHooks implements Registerable
{
    public function register(): void
    {
        add_filter('authenticate', array($this, 'blockSuspended'), 40, 3);
        add_action('wp_login', array($this, 'trackLogin'), 10, 2);
    }

    /**
     * @param null|WP_User|WP_Error $user
     * @return null|WP_User|WP_Error
     */
    public function blockSuspended($user, $username, $password)
    {
        unset($username, $password);
        if (!$user instanceof WP_User) {
            return $user;
        }
        if (!TeacherAccountService::isUsable((int) $user->ID)) {
            return new WP_Error(
                'loe_suspended',
                __('Tài khoản giáo viên đã bị khóa hoặc lưu trữ.', 'lvt-online-exam'),
                array('status' => 403)
            );
        }

        return $user;
    }

    public function trackLogin(string $userLogin, WP_User $user): void
    {
        unset($userLogin);
        update_user_meta((int) $user->ID, 'loe_last_login', gmdate('Y-m-d H:i:s'));
    }
}
