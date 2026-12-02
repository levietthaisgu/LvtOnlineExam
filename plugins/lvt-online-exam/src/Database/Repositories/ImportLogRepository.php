<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class ImportLogRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::IMPORT_LOGS;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $now = $this->now();
        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        return $this->db->insert($this->tableKey(), $data);
    }

    /**
     * @return array{items: list<object>, total: int}
     */
    public function listForTeacher(int $teacherId, bool $allTeachers, int $page, int $perPage): array
    {
        $table = $this->db->table($this->tableKey());
        $where = '1=1';
        $args = array();
        if (!$allTeachers) {
            $where = 'teacher_id = %d';
            $args[] = $teacherId;
        }
        $total = (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE {$where}", ...$args);
        $offset = max(0, ($page - 1) * $perPage);
        $args[] = $perPage;
        $args[] = $offset;
        $items = $this->db->getResults(
            "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d",
            ...$args
        ) ?? array();

        return array(
            'items' => array_values($items),
            'total' => $total,
        );
    }
}
