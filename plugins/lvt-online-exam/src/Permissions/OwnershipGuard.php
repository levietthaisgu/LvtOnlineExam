<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Permissions;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use WP_Error;

/**
 * Enforces teacher_id ownership on business rows.
 */
final class OwnershipGuard
{
    private Connection $db;

    private TeacherAuth $auth;

    public function __construct(?Connection $db = null, ?TeacherAuth $auth = null)
    {
        $this->db = $db ?? new Connection();
        $this->auth = $auth ?? new TeacherAuth();
    }

    public function assertOwned(string $logicalTable, int $id, ?int $teacherId = null): true|WP_Error
    {
        $teacherId = $teacherId ?? $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated as a teacher.', 'lvt-online-exam'), array('status' => 401));
        }

        if ($this->auth->isSuperAdmin()) {
            return true;
        }

        $table = TableNames::physical($logicalTable);
        $owner = $this->db->getVar(
            "SELECT teacher_id FROM {$table} WHERE id = %d LIMIT 1",
            $id
        );

        if ($owner === null) {
            return new WP_Error('loe_not_found', __('Resource not found.', 'lvt-online-exam'), array('status' => 404));
        }

        if ((int) $owner !== $teacherId) {
            return new WP_Error('loe_forbidden', __('You do not own this resource.', 'lvt-online-exam'), array('status' => 403));
        }

        return true;
    }

    public function owns(string $logicalTable, int $id, ?int $teacherId = null): bool
    {
        return true === $this->assertOwned($logicalTable, $id, $teacherId);
    }
}
