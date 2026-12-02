<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Analytics;

use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\Repositories\ExamRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class AnalyticsService
{
    private Connection $db;

    private ExamRepository $exams;

    private OwnershipGuard $ownership;

    public function __construct(
        ?Connection $db = null,
        ?ExamRepository $exams = null,
        ?OwnershipGuard $ownership = null
    ) {
        $this->db = $db ?? new Connection();
        $this->exams = $exams ?? new ExamRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function forExam(int $examId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $exam = $this->exams->find($examId);
        if ($exam === null) {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $attempts = $this->db->table(TableNames::ATTEMPTS);
        $results = $this->db->table(TableNames::RESULTS);
        $questions = $this->db->table(TableNames::ATTEMPT_QUESTIONS);
        $answers = $this->db->table(TableNames::ATTEMPT_ANSWERS);

        $statusRows = $this->db->getResults(
            "SELECT status, COUNT(*) AS cnt FROM {$attempts} WHERE exam_id = %d GROUP BY status",
            $examId
        ) ?? array();
        $byStatus = array(
            'in_progress' => 0,
            'submitted' => 0,
            'graded' => 0,
            'expired' => 0,
        );
        $attemptsTotal = 0;
        foreach ($statusRows as $row) {
            $key = (string) $row->status;
            $cnt = (int) $row->cnt;
            $attemptsTotal += $cnt;
            if (array_key_exists($key, $byStatus)) {
                $byStatus[$key] = $cnt;
            }
        }

        $resultStatusRows = $this->db->getResults(
            "SELECT status, COUNT(*) AS cnt FROM {$results} WHERE exam_id = %d GROUP BY status",
            $examId
        ) ?? array();
        $resultsPartial = 0;
        $resultsFinal = 0;
        foreach ($resultStatusRows as $row) {
            if ((string) $row->status === 'partial') {
                $resultsPartial = (int) $row->cnt;
            }
            if ((string) $row->status === 'final') {
                $resultsFinal = (int) $row->cnt;
            }
        }

        $pendingEssays = (int) $this->db->getVar(
            "SELECT COUNT(*) FROM {$questions} q
             INNER JOIN {$attempts} a ON a.id = q.attempt_id
             LEFT JOIN {$answers} ans ON ans.attempt_question_id = q.id AND ans.attempt_id = q.attempt_id
             WHERE a.exam_id = %d
               AND a.status IN ('submitted', 'graded')
               AND q.type = %s
               AND (ans.id IS NULL OR ans.graded_by IS NULL)",
            $examId,
            'essay'
        );

        $percentRows = $this->db->getResults(
            "SELECT percent FROM {$results} WHERE exam_id = %d ORDER BY percent ASC",
            $examId
        ) ?? array();
        $percents = array_map(static fn (object $r): float => (float) $r->percent, $percentRows);
        $stats = $this->percentStats($percents);

        $passScore = $exam->pass_score !== null ? (float) $exam->pass_score : null;
        $passRate = null;
        if ($passScore !== null && $percents !== array()) {
            $scoreMax = (float) $exam->total_score;
            $thresholdPercent = $scoreMax > 0 ? ($passScore / $scoreMax) * 100 : 0.0;
            $passed = 0;
            foreach ($percents as $p) {
                if ($p >= $thresholdPercent) {
                    ++$passed;
                }
            }
            $passRate = round(($passed / count($percents)) * 100, 2);
        }

        $buckets = $this->scoreBuckets($percents);
        $questionStats = $this->questionStats($examId);

        return array(
            'exam' => array(
                'id' => (int) $exam->id,
                'title' => (string) $exam->title,
                'status' => (string) $exam->status,
                'public_slug' => (string) $exam->public_slug,
                'pass_score' => $passScore,
                'total_score' => (float) $exam->total_score,
                'question_count' => (int) $this->db->getVar(
                    'SELECT COUNT(*) FROM ' . $this->db->table(TableNames::EXAM_QUESTIONS) . ' WHERE exam_id = %d',
                    $examId
                ),
            ),
            'summary' => array(
                'attempts_total' => $attemptsTotal,
                'attempts_in_progress' => $byStatus['in_progress'],
                'attempts_submitted' => $byStatus['submitted'],
                'attempts_graded' => $byStatus['graded'],
                'attempts_expired' => $byStatus['expired'],
                'results_partial' => $resultsPartial,
                'results_final' => $resultsFinal,
                'pending_essays' => $pendingEssays,
                'avg_percent' => $stats['avg'],
                'median_percent' => $stats['median'],
                'min_percent' => $stats['min'],
                'max_percent' => $stats['max'],
                'pass_rate' => $passRate,
            ),
            'score_buckets' => $buckets,
            'questions' => $questionStats,
        );
    }

    /**
     * @param list<float> $percents
     * @return array{avg: float|null, median: float|null, min: float|null, max: float|null}
     */
    private function percentStats(array $percents): array
    {
        if ($percents === array()) {
            return array(
                'avg' => null,
                'median' => null,
                'min' => null,
                'max' => null,
            );
        }

        $n = count($percents);
        $sum = array_sum($percents);
        $mid = intdiv($n, 2);
        if ($n % 2 === 1) {
            $median = $percents[$mid];
        } else {
            $median = ($percents[$mid - 1] + $percents[$mid]) / 2;
        }

        return array(
            'avg' => round($sum / $n, 2),
            'median' => round($median, 2),
            'min' => round(min($percents), 2),
            'max' => round(max($percents), 2),
        );
    }

    /**
     * @param list<float> $percents
     * @return list<array{label: string, min: int, max: int, count: int}>
     */
    private function scoreBuckets(array $percents): array
    {
        $defs = array(
            array('0–19', 0, 19),
            array('20–39', 20, 39),
            array('40–59', 40, 59),
            array('60–79', 60, 79),
            array('80–100', 80, 100),
        );
        $out = array();
        foreach ($defs as $def) {
            [$label, $min, $max] = $def;
            $count = 0;
            foreach ($percents as $p) {
                if ($p >= $min && $p <= $max) {
                    ++$count;
                }
            }
            $out[] = array(
                'label' => $label,
                'min' => $min,
                'max' => $max,
                'count' => $count,
            );
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function questionStats(int $examId): array
    {
        $attempts = $this->db->table(TableNames::ATTEMPTS);
        $questions = $this->db->table(TableNames::ATTEMPT_QUESTIONS);
        $answers = $this->db->table(TableNames::ATTEMPT_ANSWERS);

        $rows = $this->db->getResults(
            "SELECT
                q.source_question_id,
                MIN(q.type) AS type,
                MIN(q.stem_snapshot) AS stem,
                AVG(q.score_max) AS score_max,
                COUNT(*) AS answered_slots,
                SUM(CASE WHEN ans.is_correct = 1 THEN 1 ELSE 0 END) AS correct_count,
                SUM(CASE WHEN ans.is_correct = 0 THEN 1 ELSE 0 END) AS incorrect_count,
                SUM(CASE WHEN q.type = 'essay' AND (ans.id IS NULL OR ans.graded_by IS NULL) THEN 1 ELSE 0 END) AS ungraded_count,
                AVG(CASE WHEN ans.score IS NOT NULL THEN ans.score END) AS avg_score
             FROM {$questions} q
             INNER JOIN {$attempts} a ON a.id = q.attempt_id
             LEFT JOIN {$answers} ans ON ans.attempt_question_id = q.id AND ans.attempt_id = q.attempt_id
             WHERE a.exam_id = %d AND a.status IN ('submitted', 'graded')
             GROUP BY q.source_question_id
             ORDER BY MIN(q.sort_order) ASC, q.source_question_id ASC",
            $examId
        ) ?? array();

        $items = array();
        foreach ($rows as $row) {
            $slots = (int) $row->answered_slots;
            $correct = (int) $row->correct_count;
            $items[] = array(
                'source_question_id' => $row->source_question_id !== null ? (int) $row->source_question_id : null,
                'type' => (string) $row->type,
                'stem' => mb_substr(wp_strip_all_tags((string) $row->stem), 0, 160),
                'score_max' => round((float) $row->score_max, 2),
                'attempts' => $slots,
                'correct' => $correct,
                'incorrect' => (int) $row->incorrect_count,
                'ungraded' => (int) $row->ungraded_count,
                'avg_score' => $row->avg_score !== null ? round((float) $row->avg_score, 2) : null,
                'correct_rate' => $slots > 0 ? round(($correct / $slots) * 100, 2) : null,
            );
        }

        return $items;
    }
}
