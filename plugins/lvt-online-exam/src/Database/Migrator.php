<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database;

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

        update_option('loe_db_version', (int) LOE_DB_VERSION, false);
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
