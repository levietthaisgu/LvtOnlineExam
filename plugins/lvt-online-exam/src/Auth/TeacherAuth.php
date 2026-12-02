<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Permissions\Capabilities;
use WP_User;

/**
 * Resolves the current teacher context from the logged-in WP user.
 */
final class TeacherAuth
{
    public function isLoggedIn(): bool
    {
        return is_user_logged_in();
    }

    public function currentUser(): ?WP_User
    {
        $user = wp_get_current_user();
        if (!$user instanceof WP_User || $user->ID <= 0) {
            return null;
        }

        return $user;
    }

    public function currentTeacherId(): ?int
    {
        $user = $this->currentUser();
        if ($user === null) {
            return null;
        }

        if (!$this->canAccessDashboard($user)) {
            return null;
        }

        return (int) $user->ID;
    }

    public function canAccessDashboard(?WP_User $user = null): bool
    {
        $user = $user ?? $this->currentUser();
        if ($user === null) {
            return false;
        }

        if (!$this->isAccountActive($user)) {
            return false;
        }

        return user_can($user, Capabilities::ACCESS_DASHBOARD)
            || user_can($user, Capabilities::MANAGE_ALL)
            || user_can($user, 'manage_options');
    }

    public function isAccountActive(?WP_User $user = null): bool
    {
        $user = $user ?? $this->currentUser();
        if ($user === null) {
            return false;
        }

        return \LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService::isUsable((int) $user->ID);
    }

    public function isSuperAdmin(?WP_User $user = null): bool
    {
        $user = $user ?? $this->currentUser();
        if ($user === null) {
            return false;
        }

        return user_can($user, Capabilities::MANAGE_ALL)
            || user_can($user, 'manage_options');
    }

    /**
     * @return array<string, mixed>
     */
    public function mePayload(): array
    {
        $user = $this->currentUser();
        if ($user === null) {
            return array(
                'authenticated' => false,
            );
        }

        $caps = array();
        foreach (\LVT\OnlineExam\Permissions\Capabilities::all() as $cap) {
            if (user_can($user, $cap)) {
                $caps[] = $cap;
            }
        }

        return array(
            'authenticated' => true,
            'id' => (int) $user->ID,
            'display_name' => $user->display_name,
            'email' => $user->user_email,
            'roles' => array_values($user->roles),
            'is_super_admin' => $this->isSuperAdmin($user),
            'teacher_id' => $this->canAccessDashboard($user) ? (int) $user->ID : null,
            'capabilities' => $caps,
        );
    }
}
