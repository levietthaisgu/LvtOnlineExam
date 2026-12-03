<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Modules\Accounts\UserProfileService;
use LVT\OnlineExam\Permissions\Capabilities;
use WP_User;

/**
 * Resolves the current account context from the logged-in WP user.
 *
 * Compatibility: currentTeacherId() = owner user id for teacher/tutor/parent.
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

    /**
     * Owner user id for data ownership (legacy name teacher_id).
     */
    public function currentTeacherId(): ?int
    {
        return $this->currentAccountId();
    }

    public function currentAccountId(): ?int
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

    public function currentAccountRole(?WP_User $user = null): ?string
    {
        $user = $user ?? $this->currentUser();
        if ($user === null) {
            return null;
        }
        if ($this->isSuperAdmin($user)) {
            return null;
        }

        return Roles::accountRoleForUser($user);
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
     * LOE account roles never receive Super Admin caps.
     */
    public function isAccountUser(?WP_User $user = null): bool
    {
        return $this->currentAccountRole($user) !== null;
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
        foreach (Capabilities::all() as $cap) {
            if (user_can($user, $cap)) {
                $caps[] = $cap;
            }
        }

        $accountRole = $this->isSuperAdmin($user) ? null : Roles::accountRoleForUser($user);
        $profile = null;
        if ($accountRole !== null) {
            $profile = (new UserProfileService())->get((int) $user->ID);
        }

        $accountId = $this->canAccessDashboard($user) ? (int) $user->ID : null;

        return array(
            'authenticated' => true,
            'id' => (int) $user->ID,
            'display_name' => $user->display_name,
            'email' => $user->user_email,
            'roles' => array_values($user->roles),
            'account_role' => $accountRole,
            'account_role_label' => $accountRole ? Roles::label($accountRole) : null,
            'is_super_admin' => $this->isSuperAdmin($user),
            'teacher_id' => $accountId,
            'account_id' => $accountId,
            'profile' => $profile,
            'capabilities' => $caps,
        );
    }
}
