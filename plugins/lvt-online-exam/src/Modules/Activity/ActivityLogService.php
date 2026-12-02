<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Activity;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;

final class ActivityLogService
{
    private Connection $db;

    private TeacherAuth $auth;

    public function __construct(?Connection $db = null, ?TeacherAuth $auth = null)
    {
        $this->db = $db ?? new Connection();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @param array<string, mixed>|null $context
     */
    public function record(string $action, ?int $attemptId = null, ?array $context = null): int
    {
        $user = $this->auth->currentUser();
        $teacherId = $this->auth->currentTeacherId();

        return $this->db->insert(TableNames::ACTIVITY_LOGS, array(
            'teacher_id' => $teacherId,
            'actor_user_id' => $user ? (int) $user->ID : null,
            'attempt_id' => $attemptId,
            'action' => substr($action, 0, 64),
            'context_json' => $context !== null ? wp_json_encode($context) : null,
            'ip_address' => $this->clientIp(),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function list(int $page = 1, int $perPage = 20, string $action = ''): array
    {
        $table = $this->db->table(TableNames::ACTIVITY_LOGS);
        $where = array('1=1');
        $args = array();
        if ($action !== '') {
            $where[] = 'action = %s';
            $args[] = $action;
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE {$whereSql}", ...$args);
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $offset = ($page - 1) * $perPage;
        $args[] = $perPage;
        $args[] = $offset;
        $rows = $this->db->getResults(
            "SELECT * FROM {$table} WHERE {$whereSql} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d",
            ...$args
        ) ?? array();

        $items = array();
        foreach ($rows as $row) {
            $ctx = null;
            if (!empty($row->context_json)) {
                $decoded = json_decode((string) $row->context_json, true);
                $ctx = is_array($decoded) ? $decoded : null;
            }
            $items[] = array(
                'id' => (int) $row->id,
                'teacher_id' => $row->teacher_id !== null ? (int) $row->teacher_id : null,
                'actor_user_id' => $row->actor_user_id !== null ? (int) $row->actor_user_id : null,
                'attempt_id' => $row->attempt_id !== null ? (int) $row->attempt_id : null,
                'action' => (string) $row->action,
                'context' => $ctx,
                'ip_address' => $row->ip_address !== null ? (string) $row->ip_address : null,
                'created_at' => (string) $row->created_at,
            );
        }

        return array(
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    private function clientIp(): ?string
    {
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            return substr(sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])), 0, 45);
        }

        return null;
    }
}
