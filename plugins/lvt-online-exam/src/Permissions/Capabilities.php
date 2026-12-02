<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Permissions;

/**
 * Capability registry for Foundation (+ reserved business caps).
 */
final class Capabilities
{
    public const MANAGE_ALL = 'loe_manage_all';
    public const ACCESS_DASHBOARD = 'loe_access_dashboard';
    public const MANAGE_OWN_DATA = 'loe_manage_own_data';

    // Reserved for later modules — registered but not required by Foundation UI.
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
     * Caps granted to the teacher role.
     *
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
     * Caps granted to administrators in addition to manage_options.
     *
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
