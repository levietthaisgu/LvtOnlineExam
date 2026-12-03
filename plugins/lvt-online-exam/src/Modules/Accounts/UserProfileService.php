<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Accounts;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;

/**
 * Role-specific profile data (shared table; one row per user).
 */
final class UserProfileService
{
    private Connection $db;

    public function __construct(?Connection $db = null)
    {
        $this->db = $db ?? new Connection();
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
