<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Grading;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\AttemptRepository;
use LVT\OnlineExam\Database\Repositories\ExamRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class GradingService
{
    private AttemptRepository $attempts;

    private ExamRepository $exams;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?AttemptRepository $attempts = null,
        ?ExamRepository $exams = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->attempts = $attempts ?? new AttemptRepository();
        $this->exams = $exams ?? new ExamRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listAttempts(int $examId, int $page = 1, int $perPage = 20): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->attempts->listForExam($examId, $page, $perPage);
        $items = array();
        foreach ($result['items'] as $row) {
            $items[] = $this->summary($row);
        }

        return array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function getAttempt(int $attemptId): array|WP_Error
    {
        $attempt = $this->attempts->find($attemptId);
        if ($attempt === null) {
            return new WP_Error('loe_not_found', __('Attempt not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $owned = $this->ownership->assertOwned(TableNames::ATTEMPTS, $attemptId);
        if ($owned !== true) {
            return $owned;
        }

        return $this->teacherDetail($attempt);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function gradeEssay(int $attemptId, array $input): array|WP_Error
    {
        $attempt = $this->attempts->find($attemptId);
        if ($attempt === null) {
            return new WP_Error('loe_not_found', __('Attempt not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $owned = $this->ownership->assertOwned(TableNames::ATTEMPTS, $attemptId);
        if ($owned !== true) {
            return $owned;
        }

        if (!in_array((string) $attempt->status, array('submitted', 'graded'), true)) {
            return new WP_Error(
                'loe_invalid',
                __('Only submitted attempts can be graded.', 'lvt-online-exam'),
                array('status' => 400)
            );
        }

        $aqId = (int) ($input['attempt_question_id'] ?? 0);
        if ($aqId <= 0) {
            return new WP_Error('loe_invalid', __('attempt_question_id is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $aq = $this->attempts->findQuestion($aqId);
        if ($aq === null || (int) $aq->attempt_id !== $attemptId) {
            return new WP_Error('loe_invalid', __('Invalid attempt_question_id.', 'lvt-online-exam'), array('status' => 400));
        }

        if ((string) $aq->type !== 'essay') {
            return new WP_Error('loe_invalid', __('Only essay questions can be graded here.', 'lvt-online-exam'), array('status' => 400));
        }

        if (!array_key_exists('score', $input) || !is_numeric($input['score'])) {
            return new WP_Error('loe_invalid', __('score is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $scoreMax = (float) $aq->score_max;
        $score = round((float) $input['score'], 2);
        if ($score < 0 || $score > $scoreMax) {
            return new WP_Error(
                'loe_invalid',
                sprintf(
                    /* translators: %s: max score */
                    __('score must be between 0 and %s.', 'lvt-online-exam'),
                    number_format($scoreMax, 2, '.', '')
                ),
                array('status' => 400)
            );
        }

        $feedback = null;
        if (array_key_exists('feedback', $input) && $input['feedback'] !== null) {
            $feedback = sanitize_textarea_field((string) $input['feedback']);
            if ($feedback === '') {
                $feedback = null;
            }
        }

        if (array_key_exists('is_correct', $input) && $input['is_correct'] !== null && $input['is_correct'] !== '') {
            $isCorrect = !empty($input['is_correct']) ? 1 : 0;
        } else {
            $isCorrect = $score >= $scoreMax && $scoreMax > 0 ? 1 : ($score > 0 ? null : 0);
        }

        $teacherId = $this->auth->currentTeacherId();
        $answerRow = $this->attempts->findAnswer($attemptId, $aqId);
        $answerJson = $answerRow && $answerRow->answer_json ? (string) $answerRow->answer_json : null;

        $this->attempts->upsertAnswer($attemptId, $aqId, array(
            'answer_json' => $answerJson,
            'is_correct' => $isCorrect,
            'score' => number_format($score, 2, '.', ''),
            'auto_graded' => 0,
            'graded_by' => $teacherId,
            'graded_at' => gmdate('Y-m-d H:i:s'),
            'feedback' => $feedback,
        ));

        $this->recalculateResult($attempt);

        return $this->getAttempt($attemptId);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(object $row): array
    {
        $result = $this->attempts->findResultByAttempt((int) $row->id);
        $pending = $this->attempts->countPendingEssays((int) $row->id);

        return array(
            'id' => (int) $row->id,
            'exam_id' => (int) $row->exam_id,
            'student_name' => (string) $row->student_name,
            'student_code' => $row->student_code !== null ? (string) $row->student_code : null,
            'student_class_label' => $row->student_class_label !== null ? (string) $row->student_class_label : null,
            'status' => (string) $row->status,
            'started_at' => (string) $row->started_at,
            'expires_at' => $row->expires_at !== null ? (string) $row->expires_at : null,
            'submitted_at' => $row->submitted_at !== null ? (string) $row->submitted_at : null,
            'pending_essays' => $pending,
            'result' => $result ? array(
                'score_total' => (float) $result->score_total,
                'score_max' => (float) $result->score_max,
                'percent' => (float) $result->percent,
                'status' => (string) $result->status,
                'graded_at' => $result->graded_at !== null ? (string) $result->graded_at : null,
            ) : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherDetail(object $attempt): array
    {
        $attemptId = (int) $attempt->id;
        $exam = $this->exams->find((int) $attempt->exam_id);
        $answersByQ = array();
        foreach ($this->attempts->listAnswers($attemptId) as $ans) {
            $answersByQ[(int) $ans->attempt_question_id] = $ans;
        }

        $questions = array();
        $pendingEssays = 0;
        foreach ($this->attempts->listQuestions($attemptId) as $aq) {
            $options = array();
            if (!empty($aq->options_snapshot_json)) {
                $decoded = json_decode((string) $aq->options_snapshot_json, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $opt) {
                        if (!is_array($opt)) {
                            continue;
                        }
                        $options[] = array(
                            'id' => (int) ($opt['id'] ?? 0),
                            'label' => isset($opt['label']) ? (string) $opt['label'] : null,
                            'content' => (string) ($opt['content'] ?? ''),
                            'is_correct' => !empty($opt['is_correct']),
                        );
                    }
                }
            }

            $ans = $answersByQ[(int) $aq->id] ?? null;
            $decodedAnswer = null;
            if ($ans && $ans->answer_json) {
                $tmp = json_decode((string) $ans->answer_json, true);
                $decodedAnswer = is_array($tmp) ? $tmp : null;
            }

            // Pending = essay not yet teacher-graded.
            $essayPending = (string) $aq->type === 'essay' && ($ans === null || empty($ans->graded_by));
            if ($essayPending) {
                ++$pendingEssays;
            }

            $questions[] = array(
                'attempt_question_id' => (int) $aq->id,
                'sort_order' => (int) $aq->sort_order,
                'type' => (string) $aq->type,
                'stem' => (string) $aq->stem_snapshot,
                'score_max' => (float) $aq->score_max,
                'options' => $options,
                'answer' => $decodedAnswer,
                'is_correct' => $ans && $ans->is_correct !== null ? ((int) $ans->is_correct === 1) : null,
                'score' => $ans && $ans->score !== null ? (float) $ans->score : null,
                'auto_graded' => $ans ? ((int) $ans->auto_graded === 1) : false,
                'graded_by' => $ans && $ans->graded_by !== null ? (int) $ans->graded_by : null,
                'graded_at' => $ans && $ans->graded_at !== null ? (string) $ans->graded_at : null,
                'feedback' => $ans && $ans->feedback !== null ? (string) $ans->feedback : null,
                'pending_essay' => $essayPending,
            );
        }

        $result = $this->attempts->findResultByAttempt($attemptId);

        return array(
            'id' => $attemptId,
            'exam_id' => (int) $attempt->exam_id,
            'exam_title' => $exam ? (string) $exam->title : '',
            'student_name' => (string) $attempt->student_name,
            'student_code' => $attempt->student_code !== null ? (string) $attempt->student_code : null,
            'student_class_label' => $attempt->student_class_label !== null ? (string) $attempt->student_class_label : null,
            'status' => (string) $attempt->status,
            'started_at' => (string) $attempt->started_at,
            'expires_at' => $attempt->expires_at !== null ? (string) $attempt->expires_at : null,
            'submitted_at' => $attempt->submitted_at !== null ? (string) $attempt->submitted_at : null,
            'pending_essays' => $pendingEssays,
            'questions' => $questions,
            'result' => $result ? array(
                'score_total' => (float) $result->score_total,
                'score_max' => (float) $result->score_max,
                'percent' => (float) $result->percent,
                'status' => (string) $result->status,
                'graded_at' => $result->graded_at !== null ? (string) $result->graded_at : null,
            ) : null,
        );
    }

    private function recalculateResult(object $attempt): void
    {
        $attemptId = (int) $attempt->id;
        $scoreTotal = 0.0;
        $scoreMax = 0.0;
        $pendingEssay = false;

        foreach ($this->attempts->listQuestions($attemptId) as $aq) {
            $scoreMax += (float) $aq->score_max;
            $ans = $this->attempts->findAnswer($attemptId, (int) $aq->id);
            if ((string) $aq->type === 'essay' && ($ans === null || empty($ans->graded_by))) {
                $pendingEssay = true;
            }
            if ($ans !== null && $ans->score !== null) {
                $scoreTotal += (float) $ans->score;
            }
        }

        $percent = $scoreMax > 0 ? round(($scoreTotal / $scoreMax) * 100, 2) : 0.0;
        $resultStatus = $pendingEssay ? 'partial' : 'final';
        $attemptStatus = $pendingEssay ? 'submitted' : 'graded';

        $this->attempts->updateRow($attemptId, array(
            'status' => $attemptStatus,
        ));

        $this->attempts->upsertResult(array(
            'attempt_id' => $attemptId,
            'exam_id' => (int) $attempt->exam_id,
            'teacher_id' => (int) $attempt->teacher_id,
            'score_total' => number_format($scoreTotal, 2, '.', ''),
            'score_max' => number_format($scoreMax, 2, '.', ''),
            'percent' => number_format($percent, 2, '.', ''),
            'status' => $resultStatus,
            'graded_at' => $pendingEssay ? null : gmdate('Y-m-d H:i:s'),
        ));
    }
}
