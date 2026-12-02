<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Database\Repositories;

use LVT\OnlineExam\Database\TableNames;

final class AttemptRepository extends AbstractRepository
{
    protected function tableKey(): string
    {
        return TableNames::ATTEMPTS;
    }

    public function find(int $id): ?object
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getRow("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id);
    }

    public function findByTokenHash(string $hash): ?object
    {
        $table = $this->db->table($this->tableKey());

        return $this->db->getRow(
            "SELECT * FROM {$table} WHERE attempt_token_hash = %s LIMIT 1",
            $hash
        );
    }

    /**
     * @return array{items: list<object>, total: int}
     */
    public function listForExam(int $examId, int $page, int $perPage): array
    {
        $table = $this->db->table($this->tableKey());
        $total = (int) $this->db->getVar("SELECT COUNT(*) FROM {$table} WHERE exam_id = %d", $examId);
        $offset = max(0, ($page - 1) * $perPage);
        $items = $this->db->getResults(
            "SELECT * FROM {$table} WHERE exam_id = %d ORDER BY started_at DESC, id DESC LIMIT %d OFFSET %d",
            $examId,
            $perPage,
            $offset
        ) ?? array();

        return array(
            'items' => array_values($items),
            'total' => $total,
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

        return $this->db->update($this->tableKey(), $data, array('id' => $id), null, array('%d'));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function addQuestion(array $data): int
    {
        return $this->db->insert(TableNames::ATTEMPT_QUESTIONS, $data);
    }

    /**
     * @return list<object>
     */
    public function listQuestions(int $attemptId): array
    {
        $table = $this->db->table(TableNames::ATTEMPT_QUESTIONS);

        return $this->db->getResults(
            "SELECT * FROM {$table} WHERE attempt_id = %d ORDER BY sort_order ASC, id ASC",
            $attemptId
        ) ?? array();
    }

    public function findQuestion(int $attemptQuestionId): ?object
    {
        $table = $this->db->table(TableNames::ATTEMPT_QUESTIONS);

        return $this->db->getRow("SELECT * FROM {$table} WHERE id = %d LIMIT 1", $attemptQuestionId);
    }

    public function findAnswer(int $attemptId, int $attemptQuestionId): ?object
    {
        $table = $this->db->table(TableNames::ATTEMPT_ANSWERS);

        return $this->db->getRow(
            "SELECT * FROM {$table} WHERE attempt_id = %d AND attempt_question_id = %d LIMIT 1",
            $attemptId,
            $attemptQuestionId
        );
    }

    /**
     * @return list<object>
     */
    public function listAnswers(int $attemptId): array
    {
        $table = $this->db->table(TableNames::ATTEMPT_ANSWERS);

        return $this->db->getResults(
            "SELECT * FROM {$table} WHERE attempt_id = %d",
            $attemptId
        ) ?? array();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function upsertAnswer(int $attemptId, int $attemptQuestionId, array $data): int
    {
        $existing = $this->findAnswer($attemptId, $attemptQuestionId);
        $now = $this->now();
        if ($existing !== null) {
            $data['saved_at'] = $now;
            $data['updated_at'] = $now;
            $this->db->update(
                TableNames::ATTEMPT_ANSWERS,
                $data,
                array('id' => (int) $existing->id),
                null,
                array('%d')
            );

            return (int) $existing->id;
        }

        $data['attempt_id'] = $attemptId;
        $data['attempt_question_id'] = $attemptQuestionId;
        $data['saved_at'] = $now;
        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        return $this->db->insert(TableNames::ATTEMPT_ANSWERS, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function upsertResult(array $data): int
    {
        $table = $this->db->table(TableNames::RESULTS);
        $existing = $this->db->getRow(
            "SELECT id FROM {$table} WHERE attempt_id = %d LIMIT 1",
            (int) $data['attempt_id']
        );
        $now = $this->now();
        if ($existing !== null) {
            $data['updated_at'] = $now;
            $this->db->update(
                TableNames::RESULTS,
                $data,
                array('id' => (int) $existing->id),
                null,
                array('%d')
            );

            return (int) $existing->id;
        }

        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        return $this->db->insert(TableNames::RESULTS, $data);
    }

    public function findResultByAttempt(int $attemptId): ?object
    {
        $table = $this->db->table(TableNames::RESULTS);

        return $this->db->getRow("SELECT * FROM {$table} WHERE attempt_id = %d LIMIT 1", $attemptId);
    }

    public function countPendingEssays(int $attemptId): int
    {
        $questions = $this->db->table(TableNames::ATTEMPT_QUESTIONS);
        $answers = $this->db->table(TableNames::ATTEMPT_ANSWERS);

        return (int) $this->db->getVar(
            "SELECT COUNT(*) FROM {$questions} q
             LEFT JOIN {$answers} a ON a.attempt_question_id = q.id AND a.attempt_id = q.attempt_id
             WHERE q.attempt_id = %d AND q.type = %s AND (a.id IS NULL OR a.graded_by IS NULL)",
            $attemptId,
            'essay'
        );
    }
}
