<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Modules\Accounts\UserProfileService;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;

/**
 * Runs schema migrations based on loe_db_version.
 */
final class Migrator
{
    public function maybeMigrate(): void
    {
        $current = (int) get_option('loe_db_version', 0);
        if ($current < (int) LOE_DB_VERSION) {
            $this->migrate();
        }
    }

    public function migrate(): void
    {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset = $this->charsetCollate();
        foreach (Schema::definitions() as $logical => $columns) {
            $table = TableNames::physical($logical);
            $sql = "CREATE TABLE {$table} ({$columns}) {$charset};";
            dbDelta($sql);
        }

        $this->backfillAccountRoles();

        update_option('loe_db_version', (int) LOE_DB_VERSION, false);
    }

    /**
     * Ensure existing loe_teacher users have profile + meta without wiping data.
     */
    private function backfillAccountRoles(): void
    {
        $profiles = new UserProfileService();
        $users = get_users(array(
            'role__in' => Roles::wpRoles(),
            'fields' => array('ID'),
            'number' => -1,
        ));
        foreach ($users as $user) {
            $userId = (int) (is_object($user) ? $user->ID : $user);
            if ($userId <= 0) {
                continue;
            }
            $wpUser = get_user_by('id', $userId);
            $role = Roles::accountRoleForUser($wpUser) ?? Roles::ACCOUNT_TEACHER;
            update_user_meta($userId, 'loe_account_role', $role);
            $phone = (string) get_user_meta($userId, TeacherAccountService::META_PHONE, true);
            $profiles->upsert($userId, $role, $phone !== '' ? $phone : null, null, array());
        }
    }

    public function tableExists(string $logical): bool
    {
        global $wpdb;
        $table = TableNames::physical($logical);
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));

        return $found === $table;
    }

    /**
     * @return array<string, bool>
     */
    public function status(): array
    {
        $out = array();
        foreach (TableNames::all() as $logical) {
            $out[$logical] = $this->tableExists($logical);
        }

        return $out;
    }

    private function charsetCollate(): string
    {
        global $wpdb;

        return $wpdb->get_charset_collate();
    }
}
