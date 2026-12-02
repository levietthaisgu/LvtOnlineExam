<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Landing;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use WP_Error;

/**
 * Public teacher registration leads awaiting SA approval.
 */
final class RegistrationLeadService
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    private Connection $db;

    private TeacherAuth $auth;

    private ActivityLogService $logs;

    public function __construct(
        ?Connection $db = null,
        ?TeacherAuth $auth = null,
        ?ActivityLogService $logs = null
    ) {
        $this->db = $db ?? new Connection();
        $this->auth = $auth ?? new TeacherAuth();
        $this->logs = $logs ?? new ActivityLogService();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function submit(array $input): array|WP_Error
    {
        $fullName = sanitize_text_field((string) ($input['full_name'] ?? ''));
        $phone = sanitize_text_field((string) ($input['phone'] ?? ''));
        $email = sanitize_email((string) ($input['email'] ?? ''));
        $message = sanitize_textarea_field((string) ($input['message'] ?? ''));
        $honeypot = trim((string) ($input['company'] ?? ''));

        if ($honeypot !== '') {
            // Silent success for bots.
            return array('ok' => true, 'id' => 0);
        }
        if ($fullName === '' || mb_strlen($fullName) < 2) {
            return new WP_Error('loe_invalid', __('Vui lòng nhập họ tên.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
            return new WP_Error('loe_invalid', __('Vui lòng nhập số điện thoại hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($email !== '' && !is_email($email)) {
            return new WP_Error('loe_invalid', __('Email không hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }

        $now = gmdate('Y-m-d H:i:s');
        $id = $this->db->insert(TableNames::REGISTRATION_LEADS, array(
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email !== '' ? $email : null,
            'message' => $message !== '' ? $message : null,
            'status' => self::STATUS_PENDING,
            'ip_address' => $this->clientIp(),
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Không lưu được đăng ký.', 'lvt-online-exam'), array('status' => 500));
        }

        $this->logs->record('landing.registration_submitted', null, array(
            'lead_id' => $id,
            'phone' => $phone,
        ));

        return array(
            'ok' => true,
            'id' => $id,
            'message' => __('Đã gửi đăng ký. Super Admin sẽ duyệt và liên hệ bạn.', 'lvt-online-exam'),
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(int $page = 1, int $perPage = 20, string $status = ''): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $table = $this->db->table(TableNames::REGISTRATION_LEADS);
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
     * @return array<string, mixed>|WP_Error
     */
    public function approve(int $id, string $note = ''): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $lead = $this->find($id);
        if ($lead === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy đăng ký.', 'lvt-online-exam'), array('status' => 404));
        }
        if (($lead['status'] ?? '') === self::STATUS_APPROVED) {
            return $lead;
        }

        $email = (string) ($lead['email'] ?? '');
        if ($email === '' || !is_email($email)) {
            return new WP_Error(
                'loe_invalid',
                __('Cần email hợp lệ để tạo tài khoản giáo viên khi duyệt.', 'lvt-online-exam'),
                array('status' => 400)
            );
        }
        if (email_exists($email)) {
            return new WP_Error('loe_conflict', __('Email đã tồn tại trong hệ thống.', 'lvt-online-exam'), array('status' => 409));
        }

        $login = $this->uniqueLoginFromEmail($email);
        $password = wp_generate_password(14, true, true);
        $userId = wp_create_user($login, $password, $email);
        if ($userId instanceof WP_Error) {
            return $userId;
        }

        $userId = (int) $userId;
        $user = get_user_by('id', $userId);
        if ($user) {
            $user->set_role(Roles::TEACHER);
            wp_update_user(array(
                'ID' => $userId,
                'display_name' => (string) $lead['full_name'],
                'first_name' => (string) $lead['full_name'],
            ));
        }
        update_user_meta($userId, TeacherAccountService::META_STATUS, TeacherAccountService::STATUS_ACTIVE);
        update_user_meta($userId, TeacherAccountService::META_PHONE, (string) $lead['phone']);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->update(TableNames::REGISTRATION_LEADS, array(
            'status' => self::STATUS_APPROVED,
            'reviewed_by' => (int) get_current_user_id(),
            'reviewed_at' => $now,
            'review_note' => $note !== '' ? sanitize_text_field($note) : null,
            'created_user_id' => $userId,
            'updated_at' => $now,
        ), array('id' => $id));

        // Best-effort password setup email.
        retrieve_password($login);

        $this->logs->record('landing.registration_approved', null, array(
            'lead_id' => $id,
            'user_id' => $userId,
        ));

        $updated = $this->find($id);

        return $updated ?? array('id' => $id, 'status' => self::STATUS_APPROVED, 'created_user_id' => $userId);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function reject(int $id, string $note = ''): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $lead = $this->find($id);
        if ($lead === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy đăng ký.', 'lvt-online-exam'), array('status' => 404));
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->update(TableNames::REGISTRATION_LEADS, array(
            'status' => self::STATUS_REJECTED,
            'reviewed_by' => (int) get_current_user_id(),
            'reviewed_at' => $now,
            'review_note' => $note !== '' ? sanitize_text_field($note) : null,
            'updated_at' => $now,
        ), array('id' => $id));

        $this->logs->record('landing.registration_rejected', null, array('lead_id' => $id));

        return $this->find($id) ?? array('id' => $id, 'status' => self::STATUS_REJECTED);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function find(int $id): ?array
    {
        $table = $this->db->table(TableNames::REGISTRATION_LEADS);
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
        return array(
            'id' => (int) $row->id,
            'full_name' => (string) $row->full_name,
            'phone' => (string) $row->phone,
            'email' => $row->email !== null ? (string) $row->email : '',
            'message' => $row->message !== null ? (string) $row->message : '',
            'status' => (string) $row->status,
            'reviewed_by' => $row->reviewed_by !== null ? (int) $row->reviewed_by : null,
            'reviewed_at' => $row->reviewed_at !== null ? (string) $row->reviewed_at : null,
            'review_note' => $row->review_note !== null ? (string) $row->review_note : '',
            'created_user_id' => $row->created_user_id !== null ? (int) $row->created_user_id : null,
            'ip_address' => $row->ip_address !== null ? (string) $row->ip_address : null,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );
    }

    private function uniqueLoginFromEmail(string $email): string
    {
        $base = sanitize_user((string) strstr($email, '@', true), true);
        if ($base === '') {
            $base = 'teacher';
        }
        $login = $base;
        $i = 1;
        while (username_exists($login)) {
            $login = $base . $i;
            ++$i;
        }

        return $login;
    }

    private function clientIp(): ?string
    {
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            return substr(sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])), 0, 45);
        }

        return null;
    }
}
