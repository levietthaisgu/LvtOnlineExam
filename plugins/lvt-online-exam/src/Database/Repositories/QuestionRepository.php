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
    /**
     * @param array{
     *   search?: string,
     *   type?: string,
     *   status?: string,
     *   subject_id?: int|null,
     *   topic_id?: int|null,
     *   visibility?: string,
     *   moderation_status?: string,
     *   difficulty?: string,
     *   owner_teacher_id?: int|null,
     *   library_only?: bool,
     *   order_by?: string
     * } $filters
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
        ?int $topicId = null,
        array $filters = array()
    ): array {
        $table = $this->db->table($this->tableKey());
        $where = array('1=1');
        $args = array();

        $search = $filters['search'] ?? $search;
        $type = $filters['type'] ?? $type;
        $status = $filters['status'] ?? $status;
        $subjectId = array_key_exists('subject_id', $filters) ? $filters['subject_id'] : $subjectId;
        $topicId = array_key_exists('topic_id', $filters) ? $filters['topic_id'] : $topicId;
        $visibility = (string) ($filters['visibility'] ?? '');
        $moderation = (string) ($filters['moderation_status'] ?? '');
        $difficulty = (string) ($filters['difficulty'] ?? '');
        $ownerId = isset($filters['owner_teacher_id']) ? (int) $filters['owner_teacher_id'] : 0;
        $libraryOnly = !empty($filters['library_only']);
        $orderBy = (string) ($filters['order_by'] ?? 'updated');

        if ($libraryOnly) {
            $where[] = "visibility = 'public'";
            $where[] = "moderation_status = 'approved'";
            $where[] = "status = 'active'";
        } elseif (!$allTeachers) {
            $where[] = 'teacher_id = %d';
            $args[] = $teacherId;
        } elseif ($ownerId > 0) {
            $where[] = 'teacher_id = %d';
            $args[] = $ownerId;
        }

        if ($type !== '') {
            $where[] = 'type = %s';
            $args[] = $type;
        }
        if ($status !== '') {
            $where[] = 'status = %s';
            $args[] = $status;
        }
        if ($visibility !== '') {
            $where[] = 'visibility = %s';
            $args[] = $visibility;
        }
        if ($moderation !== '') {
            $where[] = 'moderation_status = %s';
            $args[] = $moderation;
        }
        if ($difficulty !== '') {
            $where[] = 'difficulty = %s';
            $args[] = $difficulty;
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
        $orderSql = $orderBy === 'newest'
            ? 'created_at DESC, id DESC'
            : 'updated_at DESC, id DESC';
        $args[] = $perPage;
        $args[] = $offset;
        $items = $this->db->getResults(
            "SELECT * FROM {$table} WHERE {$whereSql} ORDER BY {$orderSql} LIMIT %d OFFSET %d",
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
