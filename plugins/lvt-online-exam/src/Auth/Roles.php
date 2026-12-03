<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Permissions\Capabilities;
use WP_User;

/**
 * Installs and refreshes WordPress roles/capabilities.
 * Exactly one LOE account role per user (teacher | tutor | parent).
 */
final class Roles
{
    public const TEACHER = 'loe_teacher';
    public const TUTOR = 'loe_tutor';
    public const PARENT = 'loe_parent';

    public const ACCOUNT_TEACHER = 'teacher';
    public const ACCOUNT_TUTOR = 'tutor';
    public const ACCOUNT_PARENT = 'parent';

    /**
     * @return list<string>
     */
    public static function wpRoles(): array
    {
        return array(self::TEACHER, self::TUTOR, self::PARENT);
    }

    /**
     * @return list<string>
     */
    public static function accountRoles(): array
    {
        return array(self::ACCOUNT_TEACHER, self::ACCOUNT_TUTOR, self::ACCOUNT_PARENT);
    }

    public static function wpRoleForAccount(string $accountRole): ?string
    {
        $map = array(
            self::ACCOUNT_TEACHER => self::TEACHER,
            self::ACCOUNT_TUTOR => self::TUTOR,
            self::ACCOUNT_PARENT => self::PARENT,
        );

        return $map[$accountRole] ?? null;
    }

    public static function accountRoleForWp(string $wpRole): ?string
    {
        $map = array(
            self::TEACHER => self::ACCOUNT_TEACHER,
            self::TUTOR => self::ACCOUNT_TUTOR,
            self::PARENT => self::ACCOUNT_PARENT,
        );

        return $map[$wpRole] ?? null;
    }

    public static function isValidAccountRole(string $role): bool
    {
        return in_array($role, self::accountRoles(), true);
    }

    public static function label(string $accountRole): string
    {
        $map = array(
            self::ACCOUNT_TEACHER => __('Giáo viên', 'lvt-online-exam'),
            self::ACCOUNT_TUTOR => __('Gia sư', 'lvt-online-exam'),
            self::ACCOUNT_PARENT => __('Phụ huynh', 'lvt-online-exam'),
        );

        return $map[$accountRole] ?? $accountRole;
    }

    public static function accountRoleForUser(?WP_User $user): ?string
    {
        if ($user === null) {
            return null;
        }
        foreach (self::wpRoles() as $wpRole) {
            if (in_array($wpRole, (array) $user->roles, true)) {
                return self::accountRoleForWp($wpRole);
            }
        }

        return null;
    }

    /**
     * Assign exactly one LOE account role (clears other LOE roles).
     */
    public static function assignAccountRole(int $userId, string $accountRole): bool
    {
        $wpRole = self::wpRoleForAccount($accountRole);
        if ($wpRole === null) {
            return false;
        }
        $user = get_user_by('id', $userId);
        if (!$user instanceof WP_User) {
            return false;
        }
        $user->set_role($wpRole);
        update_user_meta($userId, 'loe_account_role', $accountRole);

        return true;
    }

    public static function install(): void
    {
        add_role(
            self::TEACHER,
            __('LVT Giáo viên', 'lvt-online-exam'),
            array_fill_keys(Capabilities::forTeacher(), true)
        );
        add_role(
            self::TUTOR,
            __('LVT Gia sư', 'lvt-online-exam'),
            array_fill_keys(Capabilities::forTutor(), true)
        );
        add_role(
            self::PARENT,
            __('LVT Phụ huynh', 'lvt-online-exam'),
            array_fill_keys(Capabilities::forParent(), true)
        );

        self::ensureCapabilities();
    }

    public static function ensureCapabilities(): void
    {
        $definitions = array(
            self::TEACHER => array(
                'label' => __('LVT Giáo viên', 'lvt-online-exam'),
                'caps' => Capabilities::forTeacher(),
            ),
            self::TUTOR => array(
                'label' => __('LVT Gia sư', 'lvt-online-exam'),
                'caps' => Capabilities::forTutor(),
            ),
            self::PARENT => array(
                'label' => __('LVT Phụ huynh', 'lvt-online-exam'),
                'caps' => Capabilities::forParent(),
            ),
        );
        foreach ($definitions as $roleName => $def) {
            $role = get_role($roleName);
            if (!$role) {
                add_role($roleName, $def['label'], array_fill_keys($def['caps'], true));
                $role = get_role($roleName);
            }
            if (!$role) {
                continue;
            }
            foreach ($def['caps'] as $cap) {
                $role->add_cap($cap);
            }
        }

        $admin = get_role('administrator');
        if ($admin) {
            foreach (Capabilities::forAdministrator() as $cap) {
                $admin->add_cap($cap);
            }
        }
    }
}
