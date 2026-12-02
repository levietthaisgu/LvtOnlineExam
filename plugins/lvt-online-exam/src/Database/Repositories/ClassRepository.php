<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class ClassRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::CLASSES;
    }

    /**
     * @return array{items: list<object>, total: int}
     */
    public function listForTeacher(int $teacherId, bool $allTeachers, int $page, int $perPage, string $search = '', string $status = ''): array
    {
        $table = $this->db->table($this->tableKey());
        $where = array('1=1');
        $args = array();

        if (!$allTeachers) {
            $where[] = 'teacher_id = %d';
            $args[] = $teacherId;
        }

        if ($status !== '') {
            $where[] = 'status = %s';
            $args[] = $status;
        }

        if ($search !== '') {
            $like = '%' . $this->db->wpdb()->esc_like($search) . '%';
            $where[] = '(name LIKE %s OR code LIKE %s OR academic_year LIKE %s)';
            $args[] = $like;
            $args[] = $like;
            $args[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE {$whereSql}", ...$args);

        $offset = max(0, ($page - 1) * $perPage);
        $args[] = $perPage;
        $args[] = $offset;
        $items = $this->db->getResults(
            "SELECT * FROM {$table} WHERE {$whereSql} ORDER BY updated_at DESC, id DESC LIMIT %d OFFSET %d",
            ...$args
        ) ?? array();

        return array(
            'items' => array_values($items),
            'total' => $total,
        );
    }

    public function find(int $id): ?object
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getRow("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id);
    }

    public function findByCode(int $teacherId, string $code): ?object
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getRow(
            "SELECT * FROM {$table} WHERE teacher_id = %d AND code = %s LIMIT 1",
            $teacherId,
            $code
        );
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

        return $this->db->update(
            $this->tableKey(),
            $data,
            array('id' => $id),
            null,
            array('%d')
        );
    }

    public function deleteRow(int $id): int
    {
        $this->db->delete(TableNames::CLASS_STUDENTS, array('class_id' => $id), array('%d'));

        return $this->db->delete($this->tableKey(), array('id' => $id), array('%d'));
    }

    public function countStudents(int $classId): int
    {
        $table = $this->db->table(TableNames::CLASS_STUDENTS);

        return (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE class_id = %d", $classId);
    }
}
