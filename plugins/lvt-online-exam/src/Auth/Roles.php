<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Auth;

use LVT\OnlineExam\Permissions\Capabilities;

/**
 * Installs and refreshes WordPress roles/capabilities.
 */
final class Roles
{
    public const TEACHER = 'loe_teacher';

    public static function install(): void
    {
        add_role(
            self::TEACHER,
            __('LVT Teacher', 'lvt-online-exam'),
            array_fill_keys(Capabilities::forTeacher(), true)
        );

        self::ensureCapabilities();
    }

    public static function ensureCapabilities(): void
    {
        $teacher = get_role(self::TEACHER);
        if ($teacher) {
            foreach (Capabilities::forTeacher() as $cap) {
                $teacher->add_cap($cap);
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
