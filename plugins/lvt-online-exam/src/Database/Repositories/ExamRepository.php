<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class ExamRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::EXAMS;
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
        string $status = '',
        ?int $subjectId = null
    ): array {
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
        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'subject_id = %d';
            $args[] = $subjectId;
        }
        if ($search !== '') {
            $like = '%' . $this->db->wpdb()->esc_like($search) . '%';
            $where[] = '(title LIKE %s OR public_slug LIKE %s)';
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

    public function findBySlug(string $slug): ?object
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getRow("SELECT * FROM {$table} WHERE public_slug = %s LIMIT 1", $slug);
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
        $this->db->delete(TableNames::EXAM_QUESTIONS, array('exam_id' => $id), array('%d'));
        $this->db->delete(TableNames::EXAM_ASSIGNMENTS, array('exam_id' => $id), array('%d'));

        return $this->db->delete($this->tableKey(), array('id' => $id), array('%d'));
    }

    public function countQuestions(int $examId): int
    {
        $table = $this->db->table(TableNames::EXAM_QUESTIONS);

        return (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE exam_id = %d", $examId);
    }

    /**
     * @return list<object>
     */
    public function listQuestions(int $examId): array
    {
        $eq = $this->db->table(TableNames::EXAM_QUESTIONS);
        $q = $this->db->table(TableNames::QUESTIONS);

        return $this->db->getResults(
            "SELECT eq.id AS exam_question_id, eq.exam_id, eq.question_id, eq.teacher_id, eq.sort_order, eq.score,
                    q.stem, q.type, q.default_score, q.subject_id, q.topic_id, q.status AS question_status
             FROM {$eq} eq
             INNER JOIN {$q} q ON q.id = eq.question_id
             WHERE eq.exam_id = %d
             ORDER BY eq.sort_order ASC, eq.id ASC",
            $examId
        ) ?? array();
    }

    public function findExamQuestion(int $examId, int $questionId): ?object
    {
        $table = $this->db->table(TableNames::EXAM_QUESTIONS);

        return $this->db->getRow(
            "SELECT * FROM {$table} WHERE exam_id = %d AND question_id = %d LIMIT 1",
            $examId,
            $questionId
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addQuestion(array $data): int
    {
        return $this->db->insert(TableNames::EXAM_QUESTIONS, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateExamQuestion(int $id, array $data): int
    {
        return $this->db->update(TableNames::EXAM_QUESTIONS, $data, array('id' => $id), null, array('%d'));
    }

    public function removeQuestion(int $examId, int $questionId): int
    {
        return $this->db->delete(
            TableNames::EXAM_QUESTIONS,
            array(
                'exam_id' => $examId,
                'question_id' => $questionId,
            ),
            array('%d', '%d')
        );
    }

    public function clearQuestions(int $examId): int
    {
        return $this->db->delete(TableNames::EXAM_QUESTIONS, array('exam_id' => $examId), array('%d'));
    }

    public function sumScores(int $examId): float
    {
        $table = $this->db->table(TableNames::EXAM_QUESTIONS);
        $sum = $this->db->getVar("SELECT COALESCE(SUM(score), 0) FROM {$table} WHERE exam_id = %d", $examId);

        return (float) $sum;
    }

    /**
     * @return list<object>
     */
    public function listAssignments(int $examId): array
    {
        $table = $this->db->table(TableNames::EXAM_ASSIGNMENTS);

        return $this->db->getResults(
            "SELECT * FROM {$table} WHERE exam_id = %d ORDER BY id ASC",
            $examId
        ) ?? array();
    }

    public function findAssignment(int $assignmentId): ?object
    {
        $table = $this->db->table(TableNames::EXAM_ASSIGNMENTS);

        return $this->db->getRow("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $assignmentId);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addAssignment(array $data): int
    {
        $data['created_at'] = $this->now();

        return $this->db->insert(TableNames::EXAM_ASSIGNMENTS, $data);
    }

    public function deleteAssignment(int $assignmentId): int
    {
        return $this->db->delete(TableNames::EXAM_ASSIGNMENTS, array('id' => $assignmentId), array('%d'));
    }

    public function hasAssignment(int $examId, ?int $classId, ?int $studentId): bool
    {
        $table = $this->db->table(TableNames::EXAM_ASSIGNMENTS);
        if ($classId !== null && $classId > 0) {
            $id = $this->db->getVar(
                "SELECT id FROM {$table} WHERE exam_id = %d AND class_id = %d LIMIT 1",
                $examId,
                $classId
            );

            return $id !== null;
        }
        if ($studentId !== null && $studentId > 0) {
            $id = $this->db->getVar(
                "SELECT id FROM {$table} WHERE exam_id = %d AND student_id = %d LIMIT 1",
                $examId,
                $studentId
            );

            return $id !== null;
        }

        return false;
    }
}
