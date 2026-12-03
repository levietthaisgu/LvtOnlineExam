<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Accounts;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use WP_Error;

/**
 * Role-specific profile data (shared table; one row per user).
 */
final class UserProfileService
{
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
     * @param array<string, mixed> $profile
     */
    public function upsert(
        int $userId,
        string $accountRole,
        ?string $phone,
        ?int $avatarId,
        array $profile
    ): void {
        if ($userId <= 0 || !Roles::isValidAccountRole($accountRole)) {
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $table = $this->db->table(TableNames::USER_PROFILES);
        $existing = $this->db->getVar("SELECT user_id FROM {$table} WHERE user_id = %d", $userId);
        $payload = array(
            'account_role' => $accountRole,
            'phone' => $phone,
            'avatar_id' => $avatarId,
            'profile_json' => $profile !== array() ? wp_json_encode($profile) : null,
            'updated_at' => $now,
        );
        if ($existing) {
            $this->db->update(TableNames::USER_PROFILES, $payload, array('user_id' => $userId));
            return;
        }
        $payload['user_id'] = $userId;
        $payload['created_at'] = $now;
        $this->db->insert(TableNames::USER_PROFILES, $payload);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(int $userId): ?array
    {
        $table = $this->db->table(TableNames::USER_PROFILES);
        $row = $this->db->getRow("SELECT * FROM {$table} WHERE user_id = %d", $userId);
        if ($row === null) {
            return null;
        }

        $profile = array();
        if (!empty($row->profile_json)) {
            $decoded = json_decode((string) $row->profile_json, true);
            if (is_array($decoded)) {
                $profile = $decoded;
            }
        }

        return array(
            'user_id' => (int) $row->user_id,
            'account_role' => (string) $row->account_role,
            'phone' => $row->phone !== null ? (string) $row->phone : '',
            'avatar_id' => $row->avatar_id !== null ? (int) $row->avatar_id : null,
            'profile' => $profile,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function getMine(): array|WP_Error
    {
        $user = $this->auth->currentUser();
        if ($user === null || !$this->auth->canAccessDashboard($user) || $this->auth->isSuperAdmin($user)) {
            return new WP_Error('loe_forbidden', __('Unauthorized.', 'lvt-online-exam'), array('status' => 403));
        }
        $role = Roles::accountRoleForUser($user);
        if ($role === null) {
            return new WP_Error('loe_forbidden', __('Unauthorized.', 'lvt-online-exam'), array('status' => 403));
        }
        $row = $this->get((int) $user->ID);
        if ($row === null) {
            $phone = (string) get_user_meta((int) $user->ID, TeacherAccountService::META_PHONE, true);
            $this->upsert((int) $user->ID, $role, $phone !== '' ? $phone : null, null, array());
            $row = $this->get((int) $user->ID);
        }

        return array(
            'display_name' => $user->display_name,
            'email' => $user->user_email,
            'account_role' => $role,
            'account_role_label' => Roles::label($role),
            'phone' => $row['phone'] ?? '',
            'avatar_id' => $row['avatar_id'] ?? null,
            'avatar_url' => get_avatar_url((int) $user->ID, array('size' => 128)),
            'profile' => $row['profile'] ?? array(),
            'field_schema' => self::fieldSchema($role),
        );
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function updateMine(array $input): array|WP_Error
    {
        $user = $this->auth->currentUser();
        if ($user === null || !$this->auth->canAccessDashboard($user) || $this->auth->isSuperAdmin($user)) {
            return new WP_Error('loe_forbidden', __('Unauthorized.', 'lvt-online-exam'), array('status' => 403));
        }
        $role = Roles::accountRoleForUser($user);
        if ($role === null) {
            return new WP_Error('loe_forbidden', __('Unauthorized.', 'lvt-online-exam'), array('status' => 403));
        }

        $displayName = sanitize_text_field((string) ($input['display_name'] ?? $user->display_name));
        if ($displayName === '' || mb_strlen($displayName) < 2) {
            return new WP_Error('loe_invalid', __('Họ tên không hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }
        $phone = sanitize_text_field((string) ($input['phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{8,20}$/', $phone)) {
            return new WP_Error('loe_invalid', __('Số điện thoại không hợp lệ.', 'lvt-online-exam'), array('status' => 400));
        }

        $profileInput = is_array($input['profile'] ?? null) ? $input['profile'] : $input;
        $profile = self::sanitizeProfileFields($role, $profileInput);

        wp_update_user(array(
            'ID' => (int) $user->ID,
            'display_name' => $displayName,
            'first_name' => $displayName,
        ));
        update_user_meta((int) $user->ID, TeacherAccountService::META_PHONE, $phone);
        $this->upsert((int) $user->ID, $role, $phone !== '' ? $phone : null, null, $profile);

        $this->logs->record('account.profile_updated', null, array(
            'user_id' => (int) $user->ID,
            'account_role' => $role,
        ));

        return $this->getMine();
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    public static function fieldSchema(string $accountRole): array
    {
        $all = array(
            'school' => array('key' => 'school', 'label' => __('Trường / trung tâm', 'lvt-online-exam'), 'type' => 'text'),
            'subjects' => array('key' => 'subjects', 'label' => __('Môn giảng dạy', 'lvt-online-exam'), 'type' => 'text'),
            'grades' => array('key' => 'grades', 'label' => __('Cấp học', 'lvt-online-exam'), 'type' => 'text'),
            'experience' => array('key' => 'experience', 'label' => __('Kinh nghiệm', 'lvt-online-exam'), 'type' => 'text'),
            'area' => array('key' => 'area', 'label' => __('Khu vực dạy', 'lvt-online-exam'), 'type' => 'text'),
            'teach_mode' => array('key' => 'teach_mode', 'label' => __('Hình thức dạy', 'lvt-online-exam'), 'type' => 'teach_mode'),
            'fee' => array('key' => 'fee', 'label' => __('Học phí tham khảo', 'lvt-online-exam'), 'type' => 'text'),
            'address' => array('key' => 'address', 'label' => __('Địa chỉ', 'lvt-online-exam'), 'type' => 'text'),
            'bio' => array('key' => 'bio', 'label' => __('Giới thiệu bản thân', 'lvt-online-exam'), 'type' => 'textarea'),
        );
        $keys = array(
            Roles::ACCOUNT_TEACHER => array('school', 'subjects', 'grades', 'experience', 'bio'),
            Roles::ACCOUNT_TUTOR => array('subjects', 'grades', 'area', 'teach_mode', 'fee', 'experience', 'bio'),
            Roles::ACCOUNT_PARENT => array('address', 'bio'),
        );
        $out = array();
        foreach ($keys[$accountRole] ?? array('bio') as $key) {
            if (isset($all[$key])) {
                $out[] = $all[$key];
            }
        }

        return $out;
    }

    /**
     * Sanitize optional role-specific fields from registration / profile forms.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function sanitizeProfileFields(string $accountRole, array $input): array
    {
        $out = array();
        $commonKeys = array('bio');
        $byRole = array(
            Roles::ACCOUNT_TEACHER => array('school', 'subjects', 'grades', 'experience', 'bio'),
            Roles::ACCOUNT_TUTOR => array(
                'subjects',
                'grades',
                'area',
                'teach_mode',
                'fee',
                'experience',
                'bio',
            ),
            Roles::ACCOUNT_PARENT => array('address', 'bio'),
        );
        $keys = $byRole[$accountRole] ?? $commonKeys;
        foreach ($keys as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $raw = $input[$key];
            if ($key === 'bio' || $key === 'address') {
                $val = sanitize_textarea_field((string) $raw);
            } else {
                $val = sanitize_text_field((string) $raw);
            }
            if ($val !== '') {
                $out[$key] = $val;
            }
        }
        if (isset($out['teach_mode'])) {
            $mode = strtolower((string) $out['teach_mode']);
            if (!in_array($mode, array('online', 'offline', 'both'), true)) {
                unset($out['teach_mode']);
            } else {
                $out['teach_mode'] = $mode;
            }
        }

        return $out;
    }
}
