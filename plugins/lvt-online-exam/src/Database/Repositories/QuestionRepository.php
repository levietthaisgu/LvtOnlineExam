<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class QuestionRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::QUESTIONS;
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
        string $type = '',
        string $status = '',
        ?int $subjectId = null,
        ?int $topicId = null
    ): array {
        $table = $this->db->table($this->tableKey());
        $where = array('1=1');
        $args = array();

        if (!$allTeachers) {
            $where[] = 'teacher_id = %d';
            $args[] = $teacherId;
        }
        if ($type !== '') {
            $where[] = 'type = %s';
            $args[] = $type;
        }
        if ($status !== '') {
            $where[] = 'status = %s';
            $args[] = $status;
        }
        if ($subjectId !== null && $subjectId > 0) {
            $where[] = 'subject_id = %d';
            $args[] = $subjectId;
        }
        if ($topicId !== null && $topicId > 0) {
            $where[] = 'topic_id = %d';
            $args[] = $topicId;
        }
        if ($search !== '') {
            $like = '%' . $this->db->wpdb()->esc_like($search) . '%';
            $where[] = 'stem LIKE %s';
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
        $this->db->delete(TableNames::QUESTION_OPTIONS, array('question_id' => $id), array('%d'));

        return $this->db->delete($this->tableKey(), array('id' => $id), array('%d'));
    }

    /**
     * @return list<object>
     */
    public function listOptions(int $questionId): array
    {
        $table = $this->db->table(TableNames::QUESTION_OPTIONS);

        return $this->db->getResults(
            "SELECT * FROM {$table} WHERE question_id = %d ORDER BY sort_order ASC, id ASC",
            $questionId
        ) ?? array();
    }

    public function findOption(int $optionId): ?object
    {
        $table = $this->db->table(TableNames::QUESTION_OPTIONS);

        return $this->db->getRow("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $optionId);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createOption(array $data): int
    {
        $now = $this->now();
        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        return $this->db->insert(TableNames::QUESTION_OPTIONS, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateOption(int $optionId, array $data): int
    {
        $data['updated_at'] = $this->now();

        return $this->db->update(
            TableNames::QUESTION_OPTIONS,
            $data,
            array('id' => $optionId),
            null,
            array('%d')
        );
    }

    public function deleteOption(int $optionId): int
    {
        return $this->db->delete(TableNames::QUESTION_OPTIONS, array('id' => $optionId), array('%d'));
    }

    public function deleteOptionsForQuestion(int $questionId): int
    {
        return $this->db->delete(TableNames::QUESTION_OPTIONS, array('question_id' => $questionId), array('%d'));
    }

    public function countOptions(int $questionId): int
    {
        $table = $this->db->table(TableNames::QUESTION_OPTIONS);

        return (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE question_id = %d", $questionId);
    }
}
