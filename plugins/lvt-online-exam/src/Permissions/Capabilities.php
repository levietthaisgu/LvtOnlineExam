<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Permissions;

use LVT\OnlineExam\Auth\Roles;

/**
 * Capability registry for account roles + Super Admin.
 */
final class Capabilities
{
    public const MANAGE_ALL = 'loe_manage_all';
    public const ACCESS_DASHBOARD = 'loe_access_dashboard';
    public const MANAGE_OWN_DATA = 'loe_manage_own_data';

    public const MANAGE_CLASSES = 'loe_manage_classes';
    public const MANAGE_STUDENTS = 'loe_manage_students';
    public const MANAGE_QUESTIONS = 'loe_manage_questions';
    public const MANAGE_EXAMS = 'loe_manage_exams';
    public const GRADE_ATTEMPTS = 'loe_grade_attempts';
    public const VIEW_ANALYTICS = 'loe_view_analytics';
    public const IMPORT_EXPORT = 'loe_import_export';
    public const MANAGE_TEACHERS = 'loe_manage_teachers';
    public const MODERATE_QUESTIONS = 'loe_moderate_questions';
    public const VIEW_PUBLIC_LIBRARY = 'loe_view_public_library';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array(
            self::MANAGE_ALL,
            self::ACCESS_DASHBOARD,
            self::MANAGE_OWN_DATA,
            self::MANAGE_CLASSES,
            self::MANAGE_STUDENTS,
            self::MANAGE_QUESTIONS,
            self::MANAGE_EXAMS,
            self::GRADE_ATTEMPTS,
            self::VIEW_ANALYTICS,
            self::IMPORT_EXPORT,
            self::MANAGE_TEACHERS,
            self::MODERATE_QUESTIONS,
            self::VIEW_PUBLIC_LIBRARY,
        );
    }

    /**
     * @return list<string>
     */
    public static function forTeacher(): array
    {
        return array(
            self::ACCESS_DASHBOARD,
            self::MANAGE_OWN_DATA,
            self::MANAGE_CLASSES,
            self::MANAGE_STUDENTS,
            self::MANAGE_QUESTIONS,
            self::MANAGE_EXAMS,
            self::GRADE_ATTEMPTS,
            self::VIEW_ANALYTICS,
            self::IMPORT_EXPORT,
            self::VIEW_PUBLIC_LIBRARY,
            'read',
        );
    }

    /**
     * Tutor shares operational modules with teacher (no SA caps).
     *
     * @return list<string>
     */
    public static function forTutor(): array
    {
        return self::forTeacher();
    }

    /**
     * Parent: children, questions/exams, results, library — no bulk import.
     *
     * @return list<string>
     */
    public static function forParent(): array
    {
        return array(
            self::ACCESS_DASHBOARD,
            self::MANAGE_OWN_DATA,
            self::MANAGE_CLASSES,
            self::MANAGE_STUDENTS,
            self::MANAGE_QUESTIONS,
            self::MANAGE_EXAMS,
            self::GRADE_ATTEMPTS,
            self::VIEW_ANALYTICS,
            self::VIEW_PUBLIC_LIBRARY,
            'read',
        );
    }

    /**
     * @return list<string>
     */
    public static function forAccountRole(string $accountRole): array
    {
        if ($accountRole === Roles::ACCOUNT_TUTOR) {
            return self::forTutor();
        }
        if ($accountRole === Roles::ACCOUNT_PARENT) {
            return self::forParent();
        }

        return self::forTeacher();
    }

    /**
     * @return list<string>
     */
    public static function forAdministrator(): array
    {
        return array_values(array_unique(array_merge(
            array(
                self::MANAGE_ALL,
                self::MANAGE_TEACHERS,
                self::MODERATE_QUESTIONS,
            ),
            self::forTeacher()
        )));
    }
}
