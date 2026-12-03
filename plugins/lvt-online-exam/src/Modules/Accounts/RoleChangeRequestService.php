<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Accounts;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use WP_Error;
use WP_User;

/**
 * Users request role changes; only Super Admin may approve/reject.
 */
final class RoleChangeRequestService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    private Connection $db;

    private TeacherAuth $auth;

    private ActivityLogService $logs;

    private UserProfileService $profiles;

    public function __construct(
        ?Connection $db = null,
        ?TeacherAuth $auth = null,
        ?ActivityLogService $logs = null,
        ?UserProfileService $profiles = null
    ) {
        $this->db = $db ?? new Connection();
        $this->auth = $auth ?? new TeacherAuth();
        $this->logs = $logs ?? new ActivityLogService();
        $this->profiles = $profiles ?? new UserProfileService();
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function submit(string $toRole, string $reason = ''): array|WP_Error
    {
        $user = $this->auth->currentUser();
        if ($user === null || !$this->auth->canAccessDashboard($user)) {
            return new WP_Error('loe_forbidden', __('Unauthorized.', 'lvt-online-exam'), array('status' => 403));
        }
        if ($this->auth->isSuperAdmin($user)) {
            return new WP_Error('loe_invalid', __('Super Admin không đổi role qua yêu cầu này.', 'lvt-online-exam'), array('status' => 400));
        }
        if (!Roles::isValidAccountRole($toRole)) {
            return new WP_Error('loe_invalid', __('Vai trò không hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        $fromRole = Roles::accountRoleForUser($user);
        if ($fromRole === null) {
            return new WP_Error('loe_invalid', __('Tài khoản không có vai trò LVT.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($fromRole === $toRole) {
            return new WP_Error('loe_invalid', __('Bạn đang ở vai trò này rồi.', 'lvt-online-exam'), array('status' => 400));
        }

        $table = $this->db->table(TableNames::ROLE_CHANGE_REQUESTS);
        $pending = (int) $this->db->getVar(
            "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND status = %s",
            (int) $user->ID,
            self::STATUS_PENDING
        );
        if ($pending > 0) {
            return new WP_Error('loe_conflict', __('Bạn đã có yêu cầu đang chờ duyệt.', 'lvt-online-exam'), array('status' => 409));
        }

        $now = gmdate('Y-m-d H:i:s');
        $id = $this->db->insert(TableNames::ROLE_CHANGE_REQUESTS, array(
            'user_id' => (int) $user->ID,
            'from_role' => $fromRole,
            'to_role' => $toRole,
            'reason' => $reason !== '' ? sanitize_textarea_field($reason) : null,
            'status' => self::STATUS_PENDING,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Không gửi được yêu cầu.', 'lvt-online-exam'), array('status' => 500));
        }

        $this->logs->record('account.role_change_requested', null, array(
            'request_id' => $id,
            'from_role' => $fromRole,
            'to_role' => $toRole,
        ));

        return $this->find($id) ?? array('id' => $id, 'status' => self::STATUS_PENDING);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listForAdmin(int $page = 1, int $perPage = 20, string $status = ''): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $table = $this->db->table(TableNames::ROLE_CHANGE_REQUESTS);
        $where = array('1=1');
        $args = array();
        if ($status !== '' && in_array($status, array(self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED), true)) {
            $where[] = 'status = %s';
            $args[] = $status;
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
            $items[] = $this->toArray($row);
        }

        return array(
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>}|WP_Error
     */
    public function listMine(): array|WP_Error
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return new WP_Error('loe_forbidden', __('Unauthorized.', 'lvt-online-exam'), array('status' => 403));
        }
        $table = $this->db->table(TableNames::ROLE_CHANGE_REQUESTS);
        $rows = $this->db->getResults(
            "SELECT * FROM {$table} WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT 50",
            (int) $user->ID
        ) ?? array();
        $items = array();
        foreach ($rows as $row) {
            $items[] = $this->toArray($row);
        }

        return array('items' => $items);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function decide(int $id, string $decision, string $note = ''): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }
        if (!in_array($decision, array(self::STATUS_APPROVED, self::STATUS_REJECTED), true)) {
            return new WP_Error('loe_invalid', __('Quyết định không hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        $req = $this->find($id);
        if ($req === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy yêu cầu.', 'lvt-online-exam'), array('status' => 404));
        }
        if (($req['status'] ?? '') !== self::STATUS_PENDING) {
            return $req;
        }

        $now = gmdate('Y-m-d H:i:s');
        if ($decision === self::STATUS_APPROVED) {
            $ok = Roles::assignAccountRole((int) $req['user_id'], (string) $req['to_role']);
            if (!$ok) {
                return new WP_Error('loe_invalid', __('Không gán được vai trò.', 'lvt-online-exam'), array('status' => 500));
            }
            $existing = $this->profiles->get((int) $req['user_id']);
            $this->profiles->upsert(
                (int) $req['user_id'],
                (string) $req['to_role'],
                $existing['phone'] ?? null,
                $existing['avatar_id'] ?? null,
                $existing['profile'] ?? array()
            );
        }

        $this->db->update(TableNames::ROLE_CHANGE_REQUESTS, array(
            'status' => $decision,
            'reviewed_by' => (int) get_current_user_id(),
            'reviewed_at' => $now,
            'review_note' => $note !== '' ? sanitize_text_field($note) : null,
            'updated_at' => $now,
        ), array('id' => $id));

        $this->logs->record('account.role_change_' . $decision, null, array(
            'request_id' => $id,
            'user_id' => (int) $req['user_id'],
            'from_role' => $req['from_role'],
            'to_role' => $req['to_role'],
        ));

        return $this->find($id) ?? $req;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function find(int $id): ?array
    {
        $table = $this->db->table(TableNames::ROLE_CHANGE_REQUESTS);
        $row = $this->db->getRow("SELECT * FROM {$table} WHERE id = %d", $id);
        if ($row === null) {
            return null;
        }

        return $this->toArray($row);
    }

    /**
     * @param object $row
     * @return array<string, mixed>
     */
    private function toArray(object $row): array
    {
        $user = get_user_by('id', (int) $row->user_id);
        return array(
            'id' => (int) $row->id,
            'user_id' => (int) $row->user_id,
            'display_name' => $user instanceof WP_User ? $user->display_name : '',
            'email' => $user instanceof WP_User ? $user->user_email : '',
            'from_role' => (string) $row->from_role,
            'to_role' => (string) $row->to_role,
            'from_role_label' => Roles::label((string) $row->from_role),
            'to_role_label' => Roles::label((string) $row->to_role),
            'reason' => $row->reason !== null ? (string) $row->reason : '',
            'status' => (string) $row->status,
            'reviewed_by' => $row->reviewed_by !== null ? (int) $row->reviewed_by : null,
            'reviewed_at' => $row->reviewed_at !== null ? (string) $row->reviewed_at : null,
            'review_note' => $row->review_note !== null ? (string) $row->review_note : '',
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );
    }
}
