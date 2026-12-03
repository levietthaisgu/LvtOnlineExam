<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database;

/**
 * Logical table keys → physical {$wpdb->prefix}loe_* names.
 */
final class TableNames
{
    public const SUBJECTS = 'subjects';
    public const TOPICS = 'topics';
    public const CLASSES = 'classes';
    public const STUDENTS = 'students';
    public const CLASS_STUDENTS = 'class_students';
    public const QUESTIONS = 'questions';
    public const QUESTION_OPTIONS = 'question_options';
    public const EXAMS = 'exams';
    public const EXAM_QUESTIONS = 'exam_questions';
    public const EXAM_ASSIGNMENTS = 'exam_assignments';
    public const ATTEMPTS = 'attempts';
    public const ATTEMPT_QUESTIONS = 'attempt_questions';
    public const ATTEMPT_ANSWERS = 'attempt_answers';
    public const RESULTS = 'results';
    public const ACTIVITY_LOGS = 'activity_logs';
    public const IMPORT_LOGS = 'import_logs';
    public const REGISTRATION_LEADS = 'registration_leads';
    public const USER_PROFILES = 'user_profiles';
    public const ROLE_CHANGE_REQUESTS = 'role_change_requests';
    public const TEACHER_CONNECTION_REQUESTS = 'teacher_connection_requests';
    public const TEACHER_CONNECTIONS = 'teacher_connections';
    public const NOTIFICATIONS = 'notifications';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array(
            self::SUBJECTS,
            self::TOPICS,
            self::CLASSES,
            self::STUDENTS,
            self::CLASS_STUDENTS,
            self::QUESTIONS,
            self::QUESTION_OPTIONS,
            self::EXAMS,
            self::EXAM_QUESTIONS,
            self::EXAM_ASSIGNMENTS,
            self::ATTEMPTS,
            self::ATTEMPT_QUESTIONS,
            self::ATTEMPT_ANSWERS,
            self::RESULTS,
            self::ACTIVITY_LOGS,
            self::IMPORT_LOGS,
            self::REGISTRATION_LEADS,
            self::USER_PROFILES,
            self::ROLE_CHANGE_REQUESTS,
            self::TEACHER_CONNECTION_REQUESTS,
            self::TEACHER_CONNECTIONS,
            self::NOTIFICATIONS,
        );
    }

    public static function physical(string $logical): string
    {
        global $wpdb;

        return $wpdb->prefix . 'loe_' . $logical;
    }
}
