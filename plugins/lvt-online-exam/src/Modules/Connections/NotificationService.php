<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Connections;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use WP_Error;

/**
 * Minimal in-app notifications for teacher connections.
 */
final class NotificationService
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
    public function create(int $userId, string $type, string $title, string $body = '', ?array $context = null): int
    {
        if ($userId <= 0) {
            return 0;
        }

        return $this->db->insert(TableNames::NOTIFICATIONS, array(
            'user_id' => $userId,
            'type' => substr($type, 0, 64),
            'title' => substr($title, 0, 191),
            'body' => $body !== '' ? $body : null,
            'context_json' => $context !== null ? wp_json_encode($context) : null,
            'is_read' => 0,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    /**
     * @return array{items: list<array<string, mixed>>, unread: int}|WP_Error
     */
    public function listMine(int $limit = 20): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Teacher authentication required.', 'lvt-online-exam'), array('status' => 401));
        }

        $table = $this->db->table(TableNames::NOTIFICATIONS);
        $limit = min(50, max(1, $limit));
        $unread = (int) $this->db->getVar(
            "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND is_read = 0",
            $teacherId
        );
        $rows = $this->db->getResults(
            "SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT %d",
            $teacherId,
            $limit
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
                'type' => (string) $row->type,
                'title' => (string) $row->title,
                'body' => $row->body !== null ? (string) $row->body : '',
                'context' => $ctx,
                'is_read' => (int) $row->is_read === 1,
                'created_at' => (string) $row->created_at,
            );
        }

        return array('items' => $items, 'unread' => $unread);
    }

    public function markRead(int $id): true|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Teacher authentication required.', 'lvt-online-exam'), array('status' => 401));
        }
        $table = $this->db->table(TableNames::NOTIFICATIONS);
        $owner = (int) $this->db->getVar("SELECT user_id FROM {$table} WHERE id = %d", $id);
        if ($owner !== $teacherId) {
            return new WP_Error('loe_forbidden', __('Not your notification.', 'lvt-online-exam'), array('status' => 403));
        }
        $this->db->update(TableNames::NOTIFICATIONS, array('is_read' => 1), array('id' => $id));

        return true;
    }
}
