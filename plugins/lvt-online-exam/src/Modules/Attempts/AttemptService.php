<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Attempts;

use LVT\OnlineExam\Auth\StudentSession;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Auth\TokenService;
use LVT\OnlineExam\Database\Repositories\AttemptRepository;
use LVT\OnlineExam\Database\Repositories\ExamRepository;
use LVT\OnlineExam\Database\Repositories\QuestionRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class AttemptService
{
    private AttemptRepository $attempts;

    private ExamRepository $exams;

    private QuestionRepository $questions;

    private TokenService $tokens;

    private StudentSession $session;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?AttemptRepository $attempts = null,
        ?ExamRepository $exams = null,
        ?QuestionRepository $questions = null,
        ?TokenService $tokens = null,
        ?StudentSession $session = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->attempts = $attempts ?? new AttemptRepository();
        $this->exams = $exams ?? new ExamRepository();
        $this->questions = $questions ?? new QuestionRepository();
        $this->tokens = $tokens ?? new TokenService();
        $this->session = $session ?? new StudentSession();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function start(string $slug, array $input): array|WP_Error
    {
        $exam = $this->exams->findBySlug($slug);
        if ($exam === null || (string) $exam->status !== 'published') {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $now = time();
        if ($exam->opens_at !== null && strtotime((string) $exam->opens_at . ' UTC') > $now) {
            return new WP_Error('loe_not_open', __('Exam is not open yet.', 'lvt-online-exam'), array('status' => 403));
        }
        if ($exam->closes_at !== null && strtotime((string) $exam->closes_at . ' UTC') < $now) {
            return new WP_Error('loe_closed', __('Exam is closed.', 'lvt-online-exam'), array('status' => 403));
        }

        $name = trim((string) ($input['student_name'] ?? ''));
        if ($name === '') {
            return new WP_Error('loe_invalid', __('student_name is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $examQuestions = $this->exams->listQuestions((int) $exam->id);
        if ($examQuestions === array()) {
            return new WP_Error('loe_invalid', __('Exam has no questions.', 'lvt-online-exam'), array('status' => 400));
        }

        if (!empty($exam->shuffle_questions)) {
            shuffle($examQuestions);
        }

        $rawToken = $this->tokens->generateRawToken();
        $startedAt = gmdate('Y-m-d H:i:s');
        $expiresAt = null;
        if ($exam->duration_minutes !== null && (int) $exam->duration_minutes > 0) {
            $expiresAt = gmdate('Y-m-d H:i:s', time() + ((int) $exam->duration_minutes * 60));
        } elseif ($exam->closes_at !== null) {
            $expiresAt = (string) $exam->closes_at;
        }

        $attemptId = $this->attempts->create(array(
            'exam_id' => (int) $exam->id,
            'teacher_id' => (int) $exam->teacher_id,
            'student_id' => null,
            'attempt_token_hash' => $this->tokens->hash($rawToken),
            'student_name' => $name,
            'student_code' => $this->nullableString($input['student_code'] ?? null),
            'student_class_label' => $this->nullableString($input['student_class_label'] ?? null),
            'status' => 'in_progress',
            'started_at' => $startedAt,
            'expires_at' => $expiresAt,
            'submitted_at' => null,
            'ip_address' => $this->clientIp(),
            'user_agent' => $this->clientUa(),
        ));

        if ($attemptId <= 0) {
            return new WP_Error('loe_db_error', __('Could not start attempt.', 'lvt-online-exam'), array('status' => 500));
        }

        $order = 0;
        foreach ($examQuestions as $eq) {
            $question = $this->questions->find((int) $eq->question_id);
            if ($question === null) {
                continue;
            }
            $options = array();
            foreach ($this->questions->listOptions((int) $question->id) as $opt) {
                $options[] = array(
                    'id' => (int) $opt->id,
                    'label' => $opt->label !== null ? (string) $opt->label : null,
                    'content' => (string) $opt->content,
                    'is_correct' => (int) $opt->is_correct === 1,
                    'sort_order' => (int) $opt->sort_order,
                );
            }
            if (!empty($exam->shuffle_options) && in_array((string) $question->type, array('multiple', 'multi', 'true_false'), true)) {
                shuffle($options);
            }

            $this->attempts->addQuestion(array(
                'attempt_id' => $attemptId,
                'source_question_id' => (int) $question->id,
                'sort_order' => $order,
                'type' => (string) $question->type,
                'stem_snapshot' => (string) $question->stem,
                'score_max' => number_format((float) $eq->score, 2, '.', ''),
                'options_snapshot_json' => $options !== array() ? wp_json_encode($options) : null,
                'settings_snapshot_json' => $question->settings_json,
            ));
            ++$order;
        }

        $cookieExpires = $expiresAt !== null ? (int) strtotime($expiresAt . ' UTC') : time() + DAY_IN_SECONDS;
        $this->session->issueCookie($rawToken, $cookieExpires);

        $payload = $this->studentPayload($attemptId, false);
        if ($payload instanceof WP_Error) {
            return $payload;
        }
        $payload['attempt_token'] = $rawToken;

        return $payload;
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function getForStudent(?string $rawToken = null): array|WP_Error
    {
        $attempt = $this->resolveAttempt($rawToken);
        if ($attempt instanceof WP_Error) {
            return $attempt;
        }

        $this->expireIfNeeded($attempt);

        return $this->studentPayload((int) $attempt->id, true === $this->isSubmitted($attempt));
    }

    /**
     * @param array<int, array<string, mixed>> $answers
     * @return array<string, mixed>|WP_Error
     */
    public function saveAnswers(array $answers, ?string $rawToken = null): array|WP_Error
    {
        $attempt = $this->resolveAttempt($rawToken);
        if ($attempt instanceof WP_Error) {
            return $attempt;
        }
        $this->expireIfNeeded($attempt);
        if ($this->isSubmitted($attempt) || (string) $attempt->status === 'expired') {
            return new WP_Error('loe_locked', __('Attempt can no longer be modified.', 'lvt-online-exam'), array('status' => 403));
        }

        foreach ($answers as $item) {
            if (!is_array($item)) {
                continue;
            }
            $aqId = (int) ($item['attempt_question_id'] ?? 0);
            if ($aqId <= 0) {
                continue;
            }
            $aq = $this->attempts->findQuestion($aqId);
            if ($aq === null || (int) $aq->attempt_id !== (int) $attempt->id) {
                return new WP_Error('loe_invalid', __('Invalid attempt_question_id.', 'lvt-online-exam'), array('status' => 400));
            }
            $answer = $item['answer'] ?? null;
            if ($answer === null) {
                continue;
            }
            $this->attempts->upsertAnswer((int) $attempt->id, $aqId, array(
                'answer_json' => wp_json_encode($answer),
                'is_correct' => null,
                'score' => null,
                'auto_graded' => 0,
                'graded_by' => null,
                'graded_at' => null,
                'feedback' => null,
            ));
        }

        return $this->studentPayload((int) $attempt->id, false);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function submit(?string $rawToken = null): array|WP_Error
    {
        $attempt = $this->resolveAttempt($rawToken);
        if ($attempt instanceof WP_Error) {
            return $attempt;
        }
        $this->expireIfNeeded($attempt);
        if ((string) $attempt->status === 'expired') {
            return new WP_Error('loe_expired', __('Attempt has expired.', 'lvt-online-exam'), array('status' => 403));
        }
        if ($this->isSubmitted($attempt)) {
            return $this->studentPayload((int) $attempt->id, true);
        }

        $scoreTotal = 0.0;
        $scoreMax = 0.0;
        $pendingEssay = false;

        foreach ($this->attempts->listQuestions((int) $attempt->id) as $aq) {
            $scoreMax += (float) $aq->score_max;
            $answerRow = $this->attempts->findAnswer((int) $attempt->id, (int) $aq->id);
            $answer = $answerRow && $answerRow->answer_json
                ? json_decode((string) $answerRow->answer_json, true)
                : null;
            if (!is_array($answer)) {
                $answer = null;
            }

            $grade = $this->autoGrade($aq, $answer);
            if ($grade['pending']) {
                $pendingEssay = true;
            }
            $scoreTotal += (float) $grade['score'];

            $this->attempts->upsertAnswer((int) $attempt->id, (int) $aq->id, array(
                'answer_json' => $answer !== null ? wp_json_encode($answer) : null,
                'is_correct' => $grade['is_correct'],
                'score' => number_format((float) $grade['score'], 2, '.', ''),
                'auto_graded' => $grade['auto_graded'] ? 1 : 0,
                'graded_by' => null,
                'graded_at' => $grade['auto_graded'] ? gmdate('Y-m-d H:i:s') : null,
                'feedback' => null,
            ));
        }

        $percent = $scoreMax > 0 ? round(($scoreTotal / $scoreMax) * 100, 2) : 0.0;
        $resultStatus = $pendingEssay ? 'partial' : 'final';
        $attemptStatus = $pendingEssay ? 'submitted' : 'graded';

        $this->attempts->updateRow((int) $attempt->id, array(
            'status' => $attemptStatus,
            'submitted_at' => gmdate('Y-m-d H:i:s'),
        ));

        $this->attempts->upsertResult(array(
            'attempt_id' => (int) $attempt->id,
            'exam_id' => (int) $attempt->exam_id,
            'teacher_id' => (int) $attempt->teacher_id,
            'score_total' => number_format($scoreTotal, 2, '.', ''),
            'score_max' => number_format($scoreMax, 2, '.', ''),
            'percent' => number_format($percent, 2, '.', ''),
            'status' => $resultStatus,
            'graded_at' => $pendingEssay ? null : gmdate('Y-m-d H:i:s'),
        ));

        return $this->studentPayload((int) $attempt->id, true);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listForExam(int $examId, int $page = 1, int $perPage = 20): array|WP_Error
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
            $items[] = $this->teacherAttemptSummary($row);
        }

        return array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return object|WP_Error
     */
    private function resolveAttempt(?string $rawToken)
    {
        $rawToken = $rawToken ?? $this->session->rawTokenFromRequest();
        if ($rawToken === null || $rawToken === '') {
            return new WP_Error('loe_unauthorized', __('Attempt token required.', 'lvt-online-exam'), array('status' => 401));
        }

        $attempt = $this->attempts->findByTokenHash($this->tokens->hash($rawToken));
        if ($attempt === null) {
            return new WP_Error('loe_unauthorized', __('Invalid attempt token.', 'lvt-online-exam'), array('status' => 401));
        }

        return $attempt;
    }

    private function expireIfNeeded(object $attempt): void
    {
        if ($this->isSubmitted($attempt) || (string) $attempt->status === 'expired') {
            return;
        }
        if ($attempt->expires_at === null) {
            return;
        }
        if (strtotime((string) $attempt->expires_at . ' UTC') >= time()) {
            return;
        }
        $this->attempts->updateRow((int) $attempt->id, array('status' => 'expired'));
        $attempt->status = 'expired';
    }

    private function isSubmitted(object $attempt): bool
    {
        return in_array((string) $attempt->status, array('submitted', 'graded'), true);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    private function studentPayload(int $attemptId, bool $includeResult): array|WP_Error
    {
        $attempt = $this->attempts->find($attemptId);
        if ($attempt === null) {
            return new WP_Error('loe_not_found', __('Attempt not found.', 'lvt-online-exam'), array('status' => 404));
        }
        $exam = $this->exams->find((int) $attempt->exam_id);
        $answersByQ = array();
        foreach ($this->attempts->listAnswers($attemptId) as $ans) {
            $answersByQ[(int) $ans->attempt_question_id] = $ans;
        }

        $questions = array();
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
                        );
                    }
                }
            }

            $item = array(
                'attempt_question_id' => (int) $aq->id,
                'sort_order' => (int) $aq->sort_order,
                'type' => (string) $aq->type,
                'stem' => (string) $aq->stem_snapshot,
                'score_max' => (float) $aq->score_max,
                'options' => $options,
            );

            if (isset($answersByQ[(int) $aq->id])) {
                $ans = $answersByQ[(int) $aq->id];
                $decodedAnswer = $ans->answer_json ? json_decode((string) $ans->answer_json, true) : null;
                $item['answer'] = is_array($decodedAnswer) ? $decodedAnswer : null;
                if ($includeResult) {
                    $item['is_correct'] = $ans->is_correct !== null ? ((int) $ans->is_correct === 1) : null;
                    $item['score'] = $ans->score !== null ? (float) $ans->score : null;
                }
            } else {
                $item['answer'] = null;
            }

            $questions[] = $item;
        }

        $payload = array(
            'attempt_id' => (int) $attempt->id,
            'exam_id' => (int) $attempt->exam_id,
            'exam_title' => $exam ? (string) $exam->title : '',
            'status' => (string) $attempt->status,
            'student_name' => (string) $attempt->student_name,
            'student_code' => $attempt->student_code !== null ? (string) $attempt->student_code : null,
            'student_class_label' => $attempt->student_class_label !== null ? (string) $attempt->student_class_label : null,
            'started_at' => (string) $attempt->started_at,
            'expires_at' => $attempt->expires_at !== null ? (string) $attempt->expires_at : null,
            'submitted_at' => $attempt->submitted_at !== null ? (string) $attempt->submitted_at : null,
            'server_time' => gmdate('c'),
            'questions' => $questions,
        );

        if ($includeResult) {
            $result = $this->attempts->findResultByAttempt($attemptId);
            $payload['result'] = $result ? array(
                'score_total' => (float) $result->score_total,
                'score_max' => (float) $result->score_max,
                'percent' => (float) $result->percent,
                'status' => (string) $result->status,
            ) : null;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed>|null $answer
     * @return array{score: float, is_correct: int|null, auto_graded: bool, pending: bool}
     */
    private function autoGrade(object $aq, ?array $answer): array
    {
        $max = (float) $aq->score_max;
        $type = (string) $aq->type;

        if ($type === 'essay') {
            return array(
                'score' => 0.0,
                'is_correct' => null,
                'auto_graded' => false,
                'pending' => true,
            );
        }

        if ($answer === null) {
            return array(
                'score' => 0.0,
                'is_correct' => 0,
                'auto_graded' => true,
                'pending' => false,
            );
        }

        $options = array();
        if (!empty($aq->options_snapshot_json)) {
            $decoded = json_decode((string) $aq->options_snapshot_json, true);
            if (is_array($decoded)) {
                $options = $decoded;
            }
        }

        if ($type === 'multiple' || $type === 'true_false') {
            $correctId = null;
            foreach ($options as $opt) {
                if (!empty($opt['is_correct'])) {
                    $correctId = (int) $opt['id'];
                    break;
                }
            }
            $given = isset($answer['option_id']) ? (int) $answer['option_id'] : null;
            if ($given === null && array_key_exists('value', $answer) && $type === 'true_false') {
                foreach ($options as $opt) {
                    $content = mb_strtolower(trim((string) ($opt['content'] ?? '')));
                    $wantTrue = !empty($answer['value']);
                    $isTrueLabel = in_array($content, array('đúng', 'dung', 'true', 'yes', '1'), true);
                    if ($wantTrue === $isTrueLabel && !empty($opt['is_correct'])) {
                        $given = (int) $opt['id'];
                        break;
                    }
                    if ($wantTrue === $isTrueLabel) {
                        $given = (int) $opt['id'];
                    }
                }
            }
            $ok = $correctId !== null && $given === $correctId;

            return array(
                'score' => $ok ? $max : 0.0,
                'is_correct' => $ok ? 1 : 0,
                'auto_graded' => true,
                'pending' => false,
            );
        }

        if ($type === 'multi') {
            $correct = array();
            foreach ($options as $opt) {
                if (!empty($opt['is_correct'])) {
                    $correct[] = (int) $opt['id'];
                }
            }
            sort($correct);
            $given = array_map('intval', is_array($answer['option_ids'] ?? null) ? $answer['option_ids'] : array());
            sort($given);
            $ok = $correct === $given;

            return array(
                'score' => $ok ? $max : 0.0,
                'is_correct' => $ok ? 1 : 0,
                'auto_graded' => true,
                'pending' => false,
            );
        }

        if ($type === 'fill') {
            $settings = array();
            if (!empty($aq->settings_snapshot_json)) {
                $decoded = json_decode((string) $aq->settings_snapshot_json, true);
                if (is_array($decoded)) {
                    $settings = $decoded;
                }
            }
            $accepted = array_map(
                static fn ($v): string => mb_strtolower(trim((string) $v)),
                is_array($settings['accepted_answers'] ?? null) ? $settings['accepted_answers'] : array()
            );
            $text = mb_strtolower(trim((string) ($answer['text'] ?? '')));
            $ok = $text !== '' && in_array($text, $accepted, true);

            return array(
                'score' => $ok ? $max : 0.0,
                'is_correct' => $ok ? 1 : 0,
                'auto_graded' => true,
                'pending' => false,
            );
        }

        return array(
            'score' => 0.0,
            'is_correct' => 0,
            'auto_graded' => true,
            'pending' => false,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherAttemptSummary(object $row): array
    {
        $result = $this->attempts->findResultByAttempt((int) $row->id);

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
            'pending_essays' => $this->attempts->countPendingEssays((int) $row->id),
            'result' => $result ? array(
                'score_total' => (float) $result->score_total,
                'score_max' => (float) $result->score_max,
                'percent' => (float) $result->percent,
                'status' => (string) $result->status,
            ) : null,
        );
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function clientIp(): ?string
    {
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            return substr(sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])), 0, 45);
        }

        return null;
    }

    private function clientUa(): ?string
    {
        if (!empty($_SERVER['HTTP_USER_AGENT'])) {
            return substr(sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_USER_AGENT'])), 0, 255);
        }

        return null;
    }
}
