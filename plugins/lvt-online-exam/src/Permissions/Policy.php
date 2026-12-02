<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Permissions;

use LVT\OnlineExam\Auth\TeacherAuth;

/**
 * High-level permission checks for REST and admin.
 */
final class Policy
{
    private TeacherAuth $auth;

    public function __construct(?TeacherAuth $auth = null)
    {
        $this->auth = $auth ?? new TeacherAuth();
    }

    public function canAccessTeacherRest(): bool
    {
        return $this->auth->canAccessDashboard();
    }

    public function requireCapability(string $capability): bool
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return false;
        }

        if ($this->auth->isSuperAdmin($user)) {
            return true;
        }

        return user_can($user, $capability);
    }
}
