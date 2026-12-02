<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use WP_Error;
use WP_User;

/**
 * Login guards, last-login tracking, and role-based admin redirect.
 */
final class AuthHooks implements Registerable
{
    private TeacherAuth $auth;

    public function __construct(?TeacherAuth $auth = null)
    {
        $this->auth = $auth ?? new TeacherAuth();
    }

    public function register(): void
    {
        add_filter('authenticate', array($this, 'blockSuspended'), 40, 3);
        add_action('wp_login', array($this, 'trackLogin'), 10, 2);
        add_filter('login_redirect', array($this, 'loginRedirect'), 20, 3);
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

    /**
     * After login, send SA / Teacher into the right plugin dashboard.
     *
     * @param string $redirectTo
     * @param string $requestedRedirectTo
     * @param WP_User|WP_Error $user
     */
    public function loginRedirect($redirectTo, $requestedRedirectTo, $user): string
    {
        unset($requestedRedirectTo);
        if (!$user instanceof WP_User) {
            return (string) $redirectTo;
        }

        if ($this->auth->isSuperAdmin($user)) {
            return admin_url('admin.php?page=lvt-online-exam-sa');
        }

        if ($this->auth->canAccessDashboard($user)) {
            return admin_url('admin.php?page=lvt-online-exam');
        }

        return (string) $redirectTo;
    }
}
