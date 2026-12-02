<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database;

/**
 * Thin $wpdb helper that forces prepared statements for queries with args.
 */
final class Connection
{
    public function wpdb(): \wpdb
    {
        global $wpdb;

        return $wpdb;
    }

    public function table(string $logical): string
    {
        return TableNames::physical($logical);
    }

    /**
     * @param mixed ...$args
     * @return array<int, object>|null
     */
    public function getResults(string $sql, mixed ...$args): ?array
    {
        $wpdb = $this->wpdb();
        if ($args !== array()) {
            $sql = $wpdb->prepare($sql, ...$args);
        }

        /** @var array<int, object>|null $rows */
        $rows = $wpdb->get_results($sql);

        return $rows;
    }

    /**
     * @param mixed ...$args
     */
    public function getRow(string $sql, mixed ...$args): ?object
    {
        $wpdb = $this->wpdb();
        if ($args !== array()) {
            $sql = $wpdb->prepare($sql, ...$args);
        }

        $row = $wpdb->get_row($sql);

        return $row instanceof \stdClass ? $row : null;
    }

    /**
     * @param mixed ...$args
     */
    public function getVar(string $sql, mixed ...$args): mixed
    {
        $wpdb = $this->wpdb();
        if ($args !== array()) {
            $sql = $wpdb->prepare($sql, ...$args);
        }

        return $wpdb->get_var($sql);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, string>|null $format
     */
    public function insert(string $logical, array $data, ?array $format = null): int
    {
        $wpdb = $this->wpdb();
        $ok = $wpdb->insert($this->table($logical), $data, $format);

        return $ok ? (int) $wpdb->insert_id : 0;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $where
     * @param array<int, string>|null $format
     * @param array<int, string>|null $whereFormat
     */
    public function update(string $logical, array $data, array $where, ?array $format = null, ?array $whereFormat = null): int
    {
        $result = $this->wpdb()->update($this->table($logical), $data, $where, $format, $whereFormat);

        return false === $result ? 0 : (int) $result;
    }

    /**
     * @param array<string, mixed> $where
     * @param array<int, string>|null $whereFormat
     */
    public function delete(string $logical, array $where, ?array $whereFormat = null): int
    {
        $result = $this->wpdb()->delete($this->table($logical), $where, $whereFormat);

        return false === $result ? 0 : (int) $result;
    }
}
