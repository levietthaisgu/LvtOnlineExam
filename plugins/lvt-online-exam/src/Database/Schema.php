<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database;

/**
 * SQL definitions for foundation tables.
 */
final class Schema
{
    /**
     * @return array<string, string> logical name => CREATE TABLE SQL body (without table name)
     */
    public static function definitions(): array
    {
        return array(
            TableNames::SUBJECTS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(191) NOT NULL,
                code VARCHAR(64) NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_id (teacher_id),
                UNIQUE KEY teacher_code (teacher_id, code)
            ",
            TableNames::TOPICS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                subject_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(191) NOT NULL,
                parent_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_id (teacher_id),
                KEY subject_id (subject_id)
            ",
            TableNames::CLASSES => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(191) NOT NULL,
                code VARCHAR(64) NULL,
                academic_year VARCHAR(32) NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_id (teacher_id)
            ",
            TableNames::STUDENTS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                student_code VARCHAR(64) NULL,
                full_name VARCHAR(191) NOT NULL,
                email VARCHAR(191) NULL,
                phone VARCHAR(32) NULL,
                meta_json LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_id (teacher_id),
                UNIQUE KEY teacher_student_code (teacher_id, student_code)
            ",
            TableNames::CLASS_STUDENTS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                class_id BIGINT UNSIGNED NOT NULL,
                student_id BIGINT UNSIGNED NOT NULL,
                teacher_id BIGINT UNSIGNED NOT NULL,
                enrolled_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY class_student (class_id, student_id),
                KEY teacher_id (teacher_id),
                KEY student_id (student_id)
            ",
            TableNames::QUESTIONS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                subject_id BIGINT UNSIGNED NULL,
                topic_id BIGINT UNSIGNED NULL,
                type VARCHAR(32) NOT NULL,
                stem LONGTEXT NOT NULL,
                explanation LONGTEXT NULL,
                default_score DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                difficulty VARCHAR(20) NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                visibility VARCHAR(20) NOT NULL DEFAULT 'private',
                moderation_status VARCHAR(20) NOT NULL DEFAULT 'none',
                published_at DATETIME NULL,
                moderated_by BIGINT UNSIGNED NULL,
                moderated_at DATETIME NULL,
                moderation_note LONGTEXT NULL,
                source_question_id BIGINT UNSIGNED NULL,
                source_teacher_id BIGINT UNSIGNED NULL,
                settings_json LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_type (teacher_id, type),
                KEY teacher_subject (teacher_id, subject_id),
                KEY visibility_moderation (visibility, moderation_status),
                KEY source_question_id (source_question_id)
            ",
            TableNames::QUESTION_OPTIONS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                question_id BIGINT UNSIGNED NOT NULL,
                teacher_id BIGINT UNSIGNED NOT NULL,
                label VARCHAR(16) NULL,
                content LONGTEXT NOT NULL,
                is_correct TINYINT(1) NOT NULL DEFAULT 0,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY question_id (question_id),
                KEY teacher_id (teacher_id)
            ",
            TableNames::EXAMS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                subject_id BIGINT UNSIGNED NULL,
                title VARCHAR(255) NOT NULL,
                description LONGTEXT NULL,
                public_slug VARCHAR(64) NOT NULL,
                duration_minutes INT NULL,
                total_score DECIMAL(10,2) NOT NULL DEFAULT 0,
                pass_score DECIMAL(10,2) NULL,
                shuffle_questions TINYINT(1) NOT NULL DEFAULT 0,
                shuffle_options TINYINT(1) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                opens_at DATETIME NULL,
                closes_at DATETIME NULL,
                settings_json LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY public_slug (public_slug),
                KEY teacher_id (teacher_id),
                KEY teacher_status (teacher_id, status)
            ",
            TableNames::EXAM_QUESTIONS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                exam_id BIGINT UNSIGNED NOT NULL,
                question_id BIGINT UNSIGNED NOT NULL,
                teacher_id BIGINT UNSIGNED NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                score DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                PRIMARY KEY (id),
                UNIQUE KEY exam_question (exam_id, question_id),
                KEY teacher_id (teacher_id)
            ",
            TableNames::EXAM_ASSIGNMENTS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                exam_id BIGINT UNSIGNED NOT NULL,
                teacher_id BIGINT UNSIGNED NOT NULL,
                class_id BIGINT UNSIGNED NULL,
                student_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY exam_id (exam_id),
                KEY teacher_id (teacher_id)
            ",
            TableNames::ATTEMPTS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                exam_id BIGINT UNSIGNED NOT NULL,
                teacher_id BIGINT UNSIGNED NOT NULL,
                student_id BIGINT UNSIGNED NULL,
                attempt_token_hash CHAR(64) NOT NULL,
                student_name VARCHAR(191) NOT NULL,
                student_code VARCHAR(64) NULL,
                student_class_label VARCHAR(191) NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'in_progress',
                started_at DATETIME NOT NULL,
                expires_at DATETIME NULL,
                submitted_at DATETIME NULL,
                ip_address VARCHAR(45) NULL,
                user_agent VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY attempt_token_hash (attempt_token_hash),
                KEY exam_status (exam_id, status),
                KEY teacher_id (teacher_id)
            ",
            TableNames::ATTEMPT_QUESTIONS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                attempt_id BIGINT UNSIGNED NOT NULL,
                source_question_id BIGINT UNSIGNED NULL,
                sort_order INT NOT NULL DEFAULT 0,
                type VARCHAR(32) NOT NULL,
                stem_snapshot LONGTEXT NOT NULL,
                score_max DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                options_snapshot_json LONGTEXT NULL,
                settings_snapshot_json LONGTEXT NULL,
                PRIMARY KEY (id),
                KEY attempt_id (attempt_id)
            ",
            TableNames::ATTEMPT_ANSWERS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                attempt_id BIGINT UNSIGNED NOT NULL,
                attempt_question_id BIGINT UNSIGNED NOT NULL,
                answer_json LONGTEXT NULL,
                is_correct TINYINT(1) NULL,
                score DECIMAL(10,2) NULL,
                auto_graded TINYINT(1) NOT NULL DEFAULT 0,
                graded_by BIGINT UNSIGNED NULL,
                graded_at DATETIME NULL,
                feedback LONGTEXT NULL,
                saved_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY attempt_question (attempt_id, attempt_question_id),
                KEY attempt_id (attempt_id)
            ",
            TableNames::RESULTS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                attempt_id BIGINT UNSIGNED NOT NULL,
                exam_id BIGINT UNSIGNED NOT NULL,
                teacher_id BIGINT UNSIGNED NOT NULL,
                score_total DECIMAL(10,2) NOT NULL DEFAULT 0,
                score_max DECIMAL(10,2) NOT NULL DEFAULT 0,
                percent DECIMAL(5,2) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'partial',
                graded_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY attempt_id (attempt_id),
                KEY exam_id (exam_id),
                KEY teacher_id (teacher_id)
            ",
            TableNames::ACTIVITY_LOGS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NULL,
                actor_user_id BIGINT UNSIGNED NULL,
                attempt_id BIGINT UNSIGNED NULL,
                action VARCHAR(64) NOT NULL,
                context_json LONGTEXT NULL,
                ip_address VARCHAR(45) NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_id (teacher_id),
                KEY created_at (created_at)
            ",
            TableNames::IMPORT_LOGS => "
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                teacher_id BIGINT UNSIGNED NOT NULL,
                type VARCHAR(32) NOT NULL,
                filename VARCHAR(255) NULL,
                status VARCHAR(20) NOT NULL,
                summary_json LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY teacher_id (teacher_id)
            ",
        );
    }
}
