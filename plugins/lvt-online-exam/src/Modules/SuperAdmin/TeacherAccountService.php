<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\SuperAdmin;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use WP_Error;
use WP_User;

final class TeacherAccountService
{
    public const META_STATUS = 'loe_account_status';
    public const META_PHONE = 'loe_phone';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_ARCHIVED = 'archived';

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

    public static function statusForUser(int $userId): string
    {
        $status = (string) get_user_meta($userId, self::META_STATUS, true);
        if (!in_array($status, array(self::STATUS_ACTIVE, self::STATUS_SUSPENDED, self::STATUS_ARCHIVED), true)) {
            return self::STATUS_ACTIVE;
        }

        return $status;
    }

    public static function isUsable(int $userId): bool
    {
        return self::statusForUser($userId) === self::STATUS_ACTIVE;
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(
        int $page = 1,
        int $perPage = 20,
        string $search = '',
        string $status = '',
        string $orderBy = 'registered',
        string $order = 'DESC',
        string $accountRole = ''
    ): array|WP_Error {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $roleIn = Roles::wpRoles();
        if ($accountRole !== '' && Roles::isValidAccountRole($accountRole)) {
            $wp = Roles::wpRoleForAccount($accountRole);
            $roleIn = $wp ? array($wp) : $roleIn;
        } else {
            // Default SA list: account roles only (not WP administrators).
            $roleIn = Roles::wpRoles();
        }
        $args = array(
            'role__in' => $roleIn,
            'number' => $perPage,
            'offset' => ($page - 1) * $perPage,
            'orderby' => 'registered',
            'order' => strtoupper($order) === 'ASC' ? 'ASC' : 'DESC',
            'count_total' => true,
        );
        if ($search !== '') {
            $args['search'] = '*' . $search . '*';
            $args['search_columns'] = array('user_login', 'user_email', 'display_name');
        }

        $query = new \WP_User_Query($args);
        $users = $query->get_results();
        $total = (int) $query->get_total();
        $items = array();
        foreach ($users as $user) {
            if (!$user instanceof WP_User) {
                continue;
            }
            $item = $this->summary($user);
            if ($status !== '' && $item['status'] !== $status) {
                continue;
            }
            $items[] = $item;
        }

        // Status filter applied after query when meta-based (approximate page).
        if ($status !== '') {
            $total = count($items);
        }

        // Optional sort by counts.
        if (in_array($orderBy, array('questions', 'exams', 'classes', 'students', 'attempts'), true)) {
            usort($items, static function (array $a, array $b) use ($orderBy, $order): int {
                $av = (int) ($a['stats'][$orderBy] ?? 0);
                $bv = (int) ($b['stats'][$orderBy] ?? 0);
                return strtoupper($order) === 'ASC' ? $av <=> $bv : $bv <=> $av;
            });
        }

        return array(
            'items' => array_values($items),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function get(int $userId): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }
        $user = get_user_by('id', $userId);
        if (!$user instanceof WP_User) {
            return new WP_Error('loe_not_found', __('Teacher not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $payload = $this->summary($user);
        $payload['classes'] = $this->listOwned(TableNames::CLASSES, $userId, 'id, name, code, status, created_at', 20);
        $payload['exams'] = $this->listOwned(TableNames::EXAMS, $userId, 'id, title, status, public_slug, created_at', 20);
        $payload['questions'] = $this->listOwned(
            TableNames::QUESTIONS,
            $userId,
            'id, stem, type, status, visibility, moderation_status, created_at',
            20
        );

        return $payload;
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function setStatus(int $userId, string $status): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }
        if (!in_array($status, array(self::STATUS_ACTIVE, self::STATUS_SUSPENDED, self::STATUS_ARCHIVED), true)) {
            return new WP_Error('loe_invalid', __('Invalid account status.', 'lvt-online-exam'), array('status' => 400));
        }
        $user = get_user_by('id', $userId);
        if (!$user instanceof WP_User) {
            return new WP_Error('loe_not_found', __('Teacher not found.', 'lvt-online-exam'), array('status' => 404));
        }
        if ((int) $user->ID === (int) $this->auth->currentTeacherId()) {
            return new WP_Error('loe_invalid', __('Cannot change your own account status here.', 'lvt-online-exam'), array('status' => 400));
        }

        update_user_meta($userId, self::META_STATUS, $status);
        if ($status === self::STATUS_SUSPENDED || $status === self::STATUS_ARCHIVED) {
            // Invalidate WP auth cookies for sessions on next request via meta flag.
            update_user_meta($userId, 'loe_sessions_invalid_before', time());
        }

        $this->logs->record('teacher.status', null, array(
            'target_user_id' => $userId,
            'status' => $status,
            'result' => 'ok',
        ));

        return $this->get($userId);
    }

    /**
     * @return array{sent: bool}|WP_Error
     */
    public function sendPasswordReset(int $userId): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }
        $user = get_user_by('id', $userId);
        if (!$user instanceof WP_User) {
            return new WP_Error('loe_not_found', __('Teacher not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $result = retrieve_password($user->user_login);
        if ($result instanceof WP_Error) {
            return $result;
        }

        $this->logs->record('teacher.password_reset', null, array(
            'target_user_id' => $userId,
            'result' => 'sent',
        ));

        return array('sent' => true);
    }

    /**
     * @return array<string, mixed>
     */
    public function systemStats(): array
    {
        $byRole = array();
        foreach (Roles::accountRoles() as $role) {
            $wp = Roles::wpRoleForAccount($role);
            $byRole[$role] = $wp ? count(get_users(array('role' => $wp, 'fields' => 'ID'))) : 0;
        }
        $accountsTotal = array_sum($byRole);
        $active = 0;
        $suspended = 0;
        foreach (get_users(array('role__in' => Roles::wpRoles(), 'fields' => array('ID'))) as $u) {
            $st = self::statusForUser((int) $u->ID);
            if ($st === self::STATUS_SUSPENDED || $st === self::STATUS_ARCHIVED) {
                ++$suspended;
            } else {
                ++$active;
            }
        }

        return array(
            'teachers_total' => $accountsTotal,
            'accounts_total' => $accountsTotal,
            'accounts_by_role' => $byRole,
            'teachers_active' => $active,
            'teachers_suspended' => $suspended,
            'questions_total' => $this->countTable(TableNames::QUESTIONS),
            'questions_private' => $this->countWhere(TableNames::QUESTIONS, "visibility = 'private'"),
            'questions_public' => $this->countWhere(TableNames::QUESTIONS, "visibility = 'public'"),
            'questions_pending' => $this->countWhere(TableNames::QUESTIONS, "moderation_status = 'pending'"),
            'exams_total' => $this->countTable(TableNames::EXAMS),
            'attempts_total' => $this->countTable(TableNames::ATTEMPTS),
            'classes_total' => $this->countTable(TableNames::CLASSES),
            'students_total' => $this->countTable(TableNames::STUDENTS),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(WP_User $user): array
    {
        $id = (int) $user->ID;
        $accountRole = Roles::accountRoleForUser($user);
        $profile = (new \LVT\OnlineExam\Modules\Accounts\UserProfileService())->get($id);

        return array(
            'id' => $id,
            'display_name' => $user->display_name,
            'username' => $user->user_login,
            'email' => $user->user_email,
            'phone' => (string) get_user_meta($id, self::META_PHONE, true) ?: null,
            'registered_at' => $user->user_registered,
            'status' => self::statusForUser($id),
            'roles' => array_values($user->roles),
            'account_role' => $accountRole,
            'account_role_label' => $accountRole ? Roles::label($accountRole) : null,
            'profile' => $profile['profile'] ?? array(),
            'last_login' => get_user_meta($id, 'loe_last_login', true) ?: null,
            'stats' => array(
                'classes' => $this->countOwned(TableNames::CLASSES, $id),
                'students' => $this->countOwned(TableNames::STUDENTS, $id),
                'questions' => $this->countOwned(TableNames::QUESTIONS, $id),
                'questions_public' => $this->countOwnedWhere(TableNames::QUESTIONS, $id, "visibility = 'public'"),
                'exams' => $this->countOwned(TableNames::EXAMS, $id),
                'attempts' => $this->countOwned(TableNames::ATTEMPTS, $id),
            ),
        );
    }

    private function countTable(string $logical): int
    {
        $table = $this->db->table($logical);

        return (int) $this->db->getVar("SELECT COUNT(*) FROM {$table}");
    }

    private function countWhere(string $logical, string $whereSql): int
    {
        $table = $this->db->table($logical);

        return (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE {$whereSql}");
    }

    private function countOwned(string $logical, int $teacherId): int
    {
        $table = $this->db->table($logical);

        return (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE teacher_id = %d", $teacherId);
    }

    private function countOwnedWhere(string $logical, int $teacherId, string $extra): int
    {
        $table = $this->db->table($logical);

        return (int) $this->db->getVar(
            "SELECT COUNT(*) FROM {$table} WHERE teacher_id = %d AND {$extra}",
            $teacherId
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listOwned(string $logical, int $teacherId, string $columns, int $limit): array
    {
        $table = $this->db->table($logical);
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- columns are internal constants.
        $rows = $this->db->getResults(
            "SELECT {$columns} FROM {$table} WHERE teacher_id = %d ORDER BY id DESC LIMIT %d",
            $teacherId,
            $limit
        ) ?? array();

        $out = array();
        foreach ($rows as $row) {
            $item = array();
            foreach ((array) $row as $k => $v) {
                if ($k === 'stem' && is_string($v)) {
                    $item[$k] = mb_substr(wp_strip_all_tags($v), 0, 120);
                } else {
                    $item[$k] = $v;
                }
            }
            $out[] = $item;
        }

        return $out;
    }
}
