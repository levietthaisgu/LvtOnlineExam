<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Landing;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Accounts\UserProfileService;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use WP_Error;

/**
 * Public registration leads awaiting SA approval (teacher / tutor / parent).
 */
final class RegistrationLeadService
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
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function submit(array $input): array|WP_Error
    {
        $fullName = sanitize_text_field((string) ($input['full_name'] ?? ''));
        $phone = sanitize_text_field((string) ($input['phone'] ?? ''));
        $email = sanitize_email((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $message = sanitize_textarea_field((string) ($input['message'] ?? ''));
        $honeypot = trim((string) ($input['company'] ?? ''));
        $requestedRole = sanitize_key((string) ($input['requested_role'] ?? Roles::ACCOUNT_TEACHER));

        if ($honeypot !== '') {
            return array('ok' => true, 'id' => 0);
        }
        if (!Roles::isValidAccountRole($requestedRole)) {
            return new WP_Error('loe_invalid', __('Vui lòng chọn vai trò hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($fullName === '' || mb_strlen($fullName) < 2) {
            return new WP_Error('loe_invalid', __('Vui lòng nhập họ tên.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($phone === '' || !preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
            return new WP_Error('loe_invalid', __('Vui lòng nhập số điện thoại hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($email === '' || !is_email($email)) {
            return new WP_Error('loe_invalid', __('Vui lòng nhập email hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        if (email_exists($email)) {
            return new WP_Error('loe_conflict', __('Email đã tồn tại trong hệ thống.', 'lvt-online-exam'), array('status' => 409));
        }
        if (strlen($password) < 8) {
            return new WP_Error('loe_invalid', __('Mật khẩu cần ít nhất 8 ký tự.', 'lvt-online-exam'), array('status' => 400));
        }

        $profile = UserProfileService::sanitizeProfileFields($requestedRole, is_array($input['profile'] ?? null) ? $input['profile'] : $input);

        $now = gmdate('Y-m-d H:i:s');
        $id = $this->db->insert(TableNames::REGISTRATION_LEADS, array(
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'message' => $message !== '' ? $message : null,
            'requested_role' => $requestedRole,
            'password_hash' => wp_hash_password($password),
            'profile_json' => $profile !== array() ? wp_json_encode($profile) : null,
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
            'requested_role' => $requestedRole,
        ));

        return array(
            'ok' => true,
            'id' => $id,
            'message' => __('Đã gửi đăng ký. Super Admin sẽ duyệt và tạo tài khoản.', 'lvt-online-exam'),
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(int $page = 1, int $perPage = 20, string $status = '', string $role = ''): array|WP_Error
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
        if ($role !== '' && Roles::isValidAccountRole($role)) {
            $where[] = 'requested_role = %s';
            $args[] = $role;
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
                __('Cần email hợp lệ để tạo tài khoản khi duyệt.', 'lvt-online-exam'),
                array('status' => 400)
            );
        }
        if (email_exists($email)) {
            return new WP_Error('loe_conflict', __('Email đã tồn tại trong hệ thống.', 'lvt-online-exam'), array('status' => 409));
        }

        $accountRole = (string) ($lead['requested_role'] ?? Roles::ACCOUNT_TEACHER);
        if (!Roles::isValidAccountRole($accountRole)) {
            $accountRole = Roles::ACCOUNT_TEACHER;
        }

        $table = $this->db->table(TableNames::REGISTRATION_LEADS);
        $hashRow = $this->db->getRow("SELECT password_hash FROM {$table} WHERE id = %d", $id);
        $hash = $hashRow && $hashRow->password_hash !== null ? (string) $hashRow->password_hash : '';

        $login = $this->uniqueLoginFromEmail($email);
        $tempPassword = wp_generate_password(14, true, true);
        $userId = wp_create_user($login, $tempPassword, $email);
        if ($userId instanceof WP_Error) {
            return $userId;
        }

        $userId = (int) $userId;
        Roles::assignAccountRole($userId, $accountRole);
        wp_update_user(array(
            'ID' => $userId,
            'display_name' => (string) $lead['full_name'],
            'first_name' => (string) $lead['full_name'],
        ));

        if ($hash !== '') {
            global $wpdb;
            $wpdb->update($wpdb->users, array('user_pass' => $hash), array('ID' => $userId));
            clean_user_cache($userId);
        }

        update_user_meta($userId, TeacherAccountService::META_STATUS, TeacherAccountService::STATUS_ACTIVE);
        update_user_meta($userId, TeacherAccountService::META_PHONE, (string) $lead['phone']);

        $profile = is_array($lead['profile'] ?? null) ? $lead['profile'] : array();
        $this->profiles->upsert($userId, $accountRole, (string) $lead['phone'], null, $profile);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->update(TableNames::REGISTRATION_LEADS, array(
            'status' => self::STATUS_APPROVED,
            'reviewed_by' => (int) get_current_user_id(),
            'reviewed_at' => $now,
            'review_note' => $note !== '' ? sanitize_text_field($note) : null,
            'created_user_id' => $userId,
            'password_hash' => null,
            'updated_at' => $now,
        ), array('id' => $id));

        $this->logs->record('landing.registration_approved', null, array(
            'lead_id' => $id,
            'user_id' => $userId,
            'account_role' => $accountRole,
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
            'password_hash' => null,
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
        $profile = array();
        if (!empty($row->profile_json)) {
            $decoded = json_decode((string) $row->profile_json, true);
            if (is_array($decoded)) {
                $profile = $decoded;
            }
        }
        $role = isset($row->requested_role) ? (string) $row->requested_role : Roles::ACCOUNT_TEACHER;

        return array(
            'id' => (int) $row->id,
            'full_name' => (string) $row->full_name,
            'phone' => (string) $row->phone,
            'email' => $row->email !== null ? (string) $row->email : '',
            'message' => $row->message !== null ? (string) $row->message : '',
            'requested_role' => $role,
            'requested_role_label' => Roles::label($role),
            'profile' => $profile,
            'has_password' => !empty($row->password_hash),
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
            $base = 'user';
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
