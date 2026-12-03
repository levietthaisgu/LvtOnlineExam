<?php
/**
 * Uninstall LVT Online Exam.
 *
 * Drops custom tables and options when the plugin is deleted,
 * unless LOE_KEEP_DATA is defined as true in wp-config.php.
 */

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

if (defined('LOE_KEEP_DATA') && LOE_KEEP_DATA) {
    return;
}

global $wpdb;

$tables = array(
    'loe_notifications',
    'loe_teacher_connections',
    'loe_teacher_connection_requests',
    'loe_role_change_requests',
    'loe_user_profiles',
    'loe_registration_leads',
    'loe_import_logs',
    'loe_activity_logs',
    'loe_results',
    'loe_attempt_answers',
    'loe_attempt_questions',
    'loe_attempts',
    'loe_exam_assignments',
    'loe_exam_questions',
    'loe_exams',
    'loe_question_options',
    'loe_questions',
    'loe_class_students',
    'loe_students',
    'loe_classes',
    'loe_topics',
    'loe_subjects',
);

foreach ($tables as $table) {
    $name = $wpdb->prefix . $table;
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are allowlisted.
    $wpdb->query("DROP TABLE IF EXISTS {$name}");
}

delete_option('loe_db_version');
delete_option('loe_installed_at');
delete_option('loe_settings');
delete_option('loe_rewrite_version');
delete_option('loe_landing_draft');
delete_option('loe_landing_published');
delete_option('loe_landing_meta');

remove_role('loe_teacher');
remove_role('loe_tutor');
remove_role('loe_parent');
