<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class TopicRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::TOPICS;
    }

    /**
     * @return array{items: list<object>, total: int}
     */
    public function listForTeacher(
        int $teacherId,
        bool $allTeachers,
        int $page,
        int $perPage,
        string $search = '',
        ?int $subjectId = null,
        ?int $parentId = null
    ): array {
        $table = $this->db->table($this->tableKey());
        $where = array('1=1');
        $args = array();

        if (!$allTeachers) {
            $where[] = 'teacher_id = %d';
            $args[] = $teacherId;
        }
        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'subject_id = %d';
            $args[] = $subjectId;
        }
        if ($parentId !== null) {
            if ($parentId === 0) {
                $where[] = 'parent_id IS NULL';
            } else {
                $where[] = 'parent_id = %d';
                $args[] = $parentId;
            }
        }
        if ($search !== '') {
            $like = '%' . $this->db->wpdb()->esc_like($search) . '%';
            $where[] = 'name LIKE %s';
            $args[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE {$whereSql}", ...$args);
        $offset = max(0, ($page - 1) * $perPage);
        $args[] = $perPage;
        $args[] = $offset;
        $items = $this->db->getResults(
            "SELECT * FROM {$table} WHERE {$whereSql} ORDER BY name ASC, id ASC LIMIT %d OFFSET %d",
            ...$args
        ) ?? array();

        return array(
            'items' => array_values($items),
            'total' => $total,
        );
    }

    /**
     * @return list<object>
     */
    public function listBySubject(int $subjectId): array
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getResults(
            "SELECT * FROM {$table} WHERE subject_id = %d ORDER BY name ASC, id ASC",
            $subjectId
        ) ?? array();
    }

    public function find(int $id): ?object
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getRow("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id);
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
     * @param array<string, mixed> $data
     */
    public function updateRow(int $id, array $data): int
    {
        $data['updated_at'] = $this->now();

        return $this->db->update($this->tableKey(), $data, array('id' => $id), null, array('%d'));
    }

    public function deleteRow(int $id): int
    {
        $children = $this->db->getResults(
            'SELECT id FROM ' . $this->db->table($this->tableKey()) . ' WHERE parent_id = %d',
            $id
        ) ?? array();
        foreach ($children as $child) {
            $this->deleteRow((int) $child->id);
        }

        return $this->db->delete($this->tableKey(), array('id' => $id), array('%d'));
    }
}
