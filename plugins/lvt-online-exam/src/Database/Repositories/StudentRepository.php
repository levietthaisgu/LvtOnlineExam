<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class StudentRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::STUDENTS;
    }

    /**
     * @return array{items: list<object>, total: int}
     */
    public function listForTeacher(int $teacherId, bool $allTeachers, int $page, int $perPage, string $search = '', ?int $classId = null): array
    {
        $students = $this->db->table($this->tableKey());
        $where = array('1=1');
        $args = array();
        $join = '';

        if (!$allTeachers) {
            $where[] = 's.teacher_id = %d';
            $args[] = $teacherId;
        }

        if ($classId !== null && $classId > 0) {
            $cs = $this->db->table(TableNames::CLASS_STUDENTS);
            $join = "INNER JOIN {$cs} cs ON cs.student_id = s.id AND cs.class_id = %d";
            array_unshift($args, $classId);
        }

        if ($search !== '') {
            $like = '%' . $this->db->wpdb()->esc_like($search) . '%';
            $where[] = '(s.full_name LIKE %s OR s.student_code LIKE %s OR s.email LIKE %s OR s.phone LIKE %s)';
            $args[] = $like;
            $args[] = $like;
            $args[] = $like;
            $args[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) $this->db->getVar(
            "SELECT COUNT(DISTINCT s.id) FROM {$students} s {$join} WHERE {$whereSql}",
            ...$args
        );

        $offset = max(0, ($page - 1) * $perPage);
        $args[] = $perPage;
        $args[] = $offset;
        $items = $this->db->getResults(
            "SELECT DISTINCT s.* FROM {$students} s {$join} WHERE {$whereSql} ORDER BY s.updated_at DESC, s.id DESC LIMIT %d OFFSET %d",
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
            "SELECT * FROM {$table} WHERE teacher_id = %d AND student_code = %s LIMIT 1",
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
        $this->db->delete(TableNames::CLASS_STUDENTS, array('student_id' => $id), array('%d'));

        return $this->db->delete($this->tableKey(), array('id' => $id), array('%d'));
    }

    /**
     * @return list<object>
     */
    public function listByClass(int $classId): array
    {
        $students = $this->db->table($this->tableKey());
        $cs = $this->db->table(TableNames::CLASS_STUDENTS);

        return $this->db->getResults(
            "SELECT s.*, cs.enrolled_at
             FROM {$cs} cs
             INNER JOIN {$students} s ON s.id = cs.student_id
             WHERE cs.class_id = %d
             ORDER BY s.full_name ASC, s.id ASC",
            $classId
        ) ?? array();
    }

    public function isEnrolled(int $classId, int $studentId): bool
    {
        $cs = $this->db->table(TableNames::CLASS_STUDENTS);
        $id = $this->db->getVar(
            "SELECT id FROM {$cs} WHERE class_id = %d AND student_id = %d LIMIT 1",
            $classId,
            $studentId
        );

        return $id !== null;
    }

    public function enroll(int $classId, int $studentId, int $teacherId): int
    {
        if ($this->isEnrolled($classId, $studentId)) {
            return 0;
        }

        return $this->db->insert(
            TableNames::CLASS_STUDENTS,
            array(
                'class_id' => $classId,
                'student_id' => $studentId,
                'teacher_id' => $teacherId,
                'enrolled_at' => $this->now(),
            ),
            array('%d', '%d', '%d', '%s')
        );
    }

    public function unenroll(int $classId, int $studentId): int
    {
        return $this->db->delete(
            TableNames::CLASS_STUDENTS,
            array(
                'class_id' => $classId,
                'student_id' => $studentId,
            ),
            array('%d', '%d')
        );
    }

    /**
     * @return list<int>
     */
    public function classIdsForStudent(int $studentId): array
    {
        $cs = $this->db->table(TableNames::CLASS_STUDENTS);
        $rows = $this->db->getResults(
            "SELECT class_id FROM {$cs} WHERE student_id = %d",
            $studentId
        ) ?? array();

        return array_map(static fn (object $row): int => (int) $row->class_id, $rows);
    }
}
