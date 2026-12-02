<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Exams;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\ExamRepository;
use LVT\OnlineExam\Database\Repositories\QuestionRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class ExamService
{
    public const STATUSES = array('draft', 'published', 'closed');

    private ExamRepository $exams;

    private QuestionRepository $questions;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?ExamRepository $exams = null,
        ?QuestionRepository $questions = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->exams = $exams ?? new ExamRepository();
        $this->questions = $questions ?? new QuestionRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(int $page = 1, int $perPage = 20, string $search = '', string $status = '', ?int $subjectId = null): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->exams->listForTeacher(
            $teacherId,
            $this->auth->isSuperAdmin(),
            $page,
            $perPage,
            $search,
            $status,
            $subjectId
        );

        $items = array();
        foreach ($result['items'] as $row) {
            $items[] = $this->toArray($row, false, true);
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
    public function get(int $id): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->exams->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        return $this->toArray($row, true, false);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function create(array $input): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            return new WP_Error('loe_invalid', __('Exam title is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $subjectId = $this->nullableId($input['subject_id'] ?? null);
        if ($subjectId !== null) {
            $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $subjectId);
            if ($owned !== true) {
                return $owned;
            }
        }

        $slug = $this->nullableString($input['public_slug'] ?? null) ?? $this->generateSlug($title);
        $slug = $this->ensureUniqueSlug($slug);

        $id = $this->exams->create(array(
            'teacher_id' => $teacherId,
            'subject_id' => $subjectId,
            'title' => $title,
            'description' => $this->nullableString($input['description'] ?? null),
            'public_slug' => $slug,
            'duration_minutes' => isset($input['duration_minutes']) && $input['duration_minutes'] !== ''
                ? max(1, (int) $input['duration_minutes'])
                : null,
            'total_score' => '0.00',
            'pass_score' => isset($input['pass_score']) && $input['pass_score'] !== '' && $input['pass_score'] !== null
                ? number_format((float) $input['pass_score'], 2, '.', '')
                : null,
            'shuffle_questions' => !empty($input['shuffle_questions']) ? 1 : 0,
            'shuffle_options' => !empty($input['shuffle_options']) ? 1 : 0,
            'status' => 'draft',
            'opens_at' => $this->nullableDateTime($input['opens_at'] ?? null),
            'closes_at' => $this->nullableDateTime($input['closes_at'] ?? null),
            'settings_json' => null,
        ));

        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Could not create exam.', 'lvt-online-exam'), array('status' => 500));
        }

        if (!empty($input['question_ids']) && is_array($input['question_ids'])) {
            $attach = $this->setQuestions($id, $input['question_ids']);
            if ($attach instanceof WP_Error) {
                $this->exams->deleteRow($id);

                return $attach;
            }
        }

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function update(int $id, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->exams->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array();
        if (array_key_exists('title', $input)) {
            $title = trim((string) $input['title']);
            if ($title === '') {
                return new WP_Error('loe_invalid', __('Exam title is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['title'] = $title;
        }
        if (array_key_exists('description', $input)) {
            $data['description'] = $this->nullableString($input['description']);
        }
        if (array_key_exists('subject_id', $input)) {
            $subjectId = $this->nullableId($input['subject_id']);
            if ($subjectId !== null) {
                $ownedSubject = $this->ownership->assertOwned(TableNames::SUBJECTS, $subjectId);
                if ($ownedSubject !== true) {
                    return $ownedSubject;
                }
            }
            $data['subject_id'] = $subjectId;
        }
        if (array_key_exists('public_slug', $input)) {
            $slug = $this->nullableString($input['public_slug']);
            if ($slug === null) {
                return new WP_Error('loe_invalid', __('public_slug cannot be empty.', 'lvt-online-exam'), array('status' => 400));
            }
            $slug = sanitize_title($slug);
            if ($slug === '') {
                return new WP_Error('loe_invalid', __('Invalid public_slug.', 'lvt-online-exam'), array('status' => 400));
            }
            $existing = $this->exams->findBySlug($slug);
            if ($existing !== null && (int) $existing->id !== $id) {
                return new WP_Error('loe_conflict', __('public_slug already in use.', 'lvt-online-exam'), array('status' => 409));
            }
            $data['public_slug'] = $slug;
        }
        if (array_key_exists('duration_minutes', $input)) {
            $data['duration_minutes'] = $input['duration_minutes'] === null || $input['duration_minutes'] === ''
                ? null
                : max(1, (int) $input['duration_minutes']);
        }
        if (array_key_exists('pass_score', $input)) {
            $data['pass_score'] = $input['pass_score'] === null || $input['pass_score'] === ''
                ? null
                : number_format((float) $input['pass_score'], 2, '.', '');
        }
        if (array_key_exists('shuffle_questions', $input)) {
            $data['shuffle_questions'] = !empty($input['shuffle_questions']) ? 1 : 0;
        }
        if (array_key_exists('shuffle_options', $input)) {
            $data['shuffle_options'] = !empty($input['shuffle_options']) ? 1 : 0;
        }
        if (array_key_exists('opens_at', $input)) {
            $data['opens_at'] = $this->nullableDateTime($input['opens_at']);
        }
        if (array_key_exists('closes_at', $input)) {
            $data['closes_at'] = $this->nullableDateTime($input['closes_at']);
        }

        if ($data !== array()) {
            $this->exams->updateRow($id, $data);
        }

        if (array_key_exists('question_ids', $input) && is_array($input['question_ids'])) {
            $attach = $this->setQuestions($id, $input['question_ids']);
            if ($attach instanceof WP_Error) {
                return $attach;
            }
        }

        return $this->get($id);
    }

    public function delete(int $id): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->exams->deleteRow($id);

        return true;
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function publish(int $id): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $id);
        if ($owned !== true) {
            return $owned;
        }

        if ($this->exams->countQuestions($id) < 1) {
            return new WP_Error('loe_invalid', __('Add at least one question before publishing.', 'lvt-online-exam'), array('status' => 400));
        }

        $this->recalcTotalScore($id);
        $this->exams->updateRow($id, array('status' => 'published'));

        return $this->get($id);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function close(int $id): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->exams->updateRow($id, array('status' => 'closed'));

        return $this->get($id);
    }

    /**
     * @return list<array<string, mixed>>|WP_Error
     */
    public function listQuestions(int $examId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $items = array();
        foreach ($this->exams->listQuestions($examId) as $row) {
            $items[] = $this->examQuestionToArray($row);
        }

        return $items;
    }

    /**
     * @param list<int|array<string, mixed>> $questionItems
     * @return array<string, mixed>|WP_Error
     */
    public function setQuestions(int $examId, array $questionItems): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $exam = $this->exams->find($examId);
        if ($exam === null) {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $normalized = array();
        $order = 0;
        foreach ($questionItems as $item) {
            if (is_int($item) || (is_string($item) && ctype_digit((string) $item))) {
                $qid = (int) $item;
                $score = null;
            } elseif (is_array($item)) {
                $qid = (int) ($item['question_id'] ?? $item['id'] ?? 0);
                $score = isset($item['score']) ? (float) $item['score'] : null;
                if (isset($item['sort_order'])) {
                    $order = (int) $item['sort_order'];
                }
            } else {
                continue;
            }
            if ($qid <= 0) {
                continue;
            }
            $qOwned = $this->ownership->assertOwned(TableNames::QUESTIONS, $qid);
            if ($qOwned !== true) {
                return $qOwned;
            }
            $question = $this->questions->find($qid);
            if ($question === null) {
                return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
            }
            $normalized[] = array(
                'question_id' => $qid,
                'score' => $score !== null ? $score : (float) $question->default_score,
                'sort_order' => $order,
            );
            ++$order;
        }

        $this->exams->clearQuestions($examId);
        foreach ($normalized as $item) {
            $this->exams->addQuestion(array(
                'exam_id' => $examId,
                'question_id' => $item['question_id'],
                'teacher_id' => (int) $exam->teacher_id,
                'sort_order' => $item['sort_order'],
                'score' => number_format((float) $item['score'], 2, '.', ''),
            ));
        }

        $this->recalcTotalScore($examId);

        return $this->get($examId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function addQuestion(int $examId, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $exam = $this->exams->find($examId);
        if ($exam === null) {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $qid = (int) ($input['question_id'] ?? 0);
        if ($qid <= 0) {
            return new WP_Error('loe_invalid', __('question_id is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $qOwned = $this->ownership->assertOwned(TableNames::QUESTIONS, $qid);
        if ($qOwned !== true) {
            return $qOwned;
        }

        $question = $this->questions->find($qid);
        if ($question === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        if ($this->exams->findExamQuestion($examId, $qid) !== null) {
            return new WP_Error('loe_conflict', __('Question already in exam.', 'lvt-online-exam'), array('status' => 409));
        }

        $score = isset($input['score']) ? (float) $input['score'] : (float) $question->default_score;
        $sort = isset($input['sort_order']) ? (int) $input['sort_order'] : $this->exams->countQuestions($examId);

        $this->exams->addQuestion(array(
            'exam_id' => $examId,
            'question_id' => $qid,
            'teacher_id' => (int) $exam->teacher_id,
            'sort_order' => $sort,
            'score' => number_format($score, 2, '.', ''),
        ));
        $this->recalcTotalScore($examId);

        return $this->get($examId);
    }

    public function removeQuestion(int $examId, int $questionId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $this->exams->removeQuestion($examId, $questionId);
        $this->recalcTotalScore($examId);

        return $this->get($examId);
    }

    /**
     * @return list<array<string, mixed>>|WP_Error
     */
    public function listAssignments(int $examId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $items = array();
        foreach ($this->exams->listAssignments($examId) as $row) {
            $items[] = $this->assignmentToArray($row);
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function addAssignment(int $examId, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $exam = $this->exams->find($examId);
        if ($exam === null) {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $classId = $this->nullableId($input['class_id'] ?? null);
        $studentId = $this->nullableId($input['student_id'] ?? null);
        if ($classId === null && $studentId === null) {
            return new WP_Error('loe_invalid', __('class_id or student_id is required.', 'lvt-online-exam'), array('status' => 400));
        }
        if ($classId !== null && $studentId !== null) {
            return new WP_Error('loe_invalid', __('Provide either class_id or student_id, not both.', 'lvt-online-exam'), array('status' => 400));
        }

        if ($classId !== null) {
            $classOwned = $this->ownership->assertOwned(TableNames::CLASSES, $classId);
            if ($classOwned !== true) {
                return $classOwned;
            }
        }
        if ($studentId !== null) {
            $studentOwned = $this->ownership->assertOwned(TableNames::STUDENTS, $studentId);
            if ($studentOwned !== true) {
                return $studentOwned;
            }
        }

        if ($this->exams->hasAssignment($examId, $classId, $studentId)) {
            return new WP_Error('loe_conflict', __('Assignment already exists.', 'lvt-online-exam'), array('status' => 409));
        }

        $assignmentId = $this->exams->addAssignment(array(
            'exam_id' => $examId,
            'teacher_id' => (int) $exam->teacher_id,
            'class_id' => $classId,
            'student_id' => $studentId,
        ));

        if ($assignmentId <= 0) {
            return new WP_Error('loe_db_error', __('Could not create assignment.', 'lvt-online-exam'), array('status' => 500));
        }

        $row = $this->exams->findAssignment($assignmentId);

        return $row ? $this->assignmentToArray($row) : new WP_Error('loe_db_error', __('Assignment created but not found.', 'lvt-online-exam'), array('status' => 500));
    }

    public function removeAssignment(int $examId, int $assignmentId): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->exams->findAssignment($assignmentId);
        if ($row === null || (int) $row->exam_id !== $examId) {
            return new WP_Error('loe_not_found', __('Assignment not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $this->exams->deleteAssignment($assignmentId);

        return true;
    }

    /**
     * Public metadata for a published exam (no answers).
     *
     * @return array<string, mixed>|WP_Error
     */
    public function publicBySlug(string $slug): array|WP_Error
    {
        $row = $this->exams->findBySlug($slug);
        if ($row === null || (string) $row->status !== 'published') {
            return new WP_Error('loe_not_found', __('Exam not found.', 'lvt-online-exam'), array('status' => 404));
        }

        return array(
            'title' => (string) $row->title,
            'description' => $row->description !== null ? (string) $row->description : null,
            'public_slug' => (string) $row->public_slug,
            'duration_minutes' => $row->duration_minutes !== null ? (int) $row->duration_minutes : null,
            'total_score' => (float) $row->total_score,
            'question_count' => $this->exams->countQuestions((int) $row->id),
            'opens_at' => $row->opens_at !== null ? (string) $row->opens_at : null,
            'closes_at' => $row->closes_at !== null ? (string) $row->closes_at : null,
            'status' => (string) $row->status,
        );
    }

    private function recalcTotalScore(int $examId): void
    {
        $sum = $this->exams->sumScores($examId);
        $this->exams->updateRow($examId, array(
            'total_score' => number_format($sum, 2, '.', ''),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row, bool $withDetails, bool $withCounts): array
    {
        $payload = array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'subject_id' => $row->subject_id !== null ? (int) $row->subject_id : null,
            'title' => (string) $row->title,
            'description' => $row->description !== null ? (string) $row->description : null,
            'public_slug' => (string) $row->public_slug,
            'duration_minutes' => $row->duration_minutes !== null ? (int) $row->duration_minutes : null,
            'total_score' => (float) $row->total_score,
            'pass_score' => $row->pass_score !== null ? (float) $row->pass_score : null,
            'shuffle_questions' => (int) $row->shuffle_questions === 1,
            'shuffle_options' => (int) $row->shuffle_options === 1,
            'status' => (string) $row->status,
            'opens_at' => $row->opens_at !== null ? (string) $row->opens_at : null,
            'closes_at' => $row->closes_at !== null ? (string) $row->closes_at : null,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );

        if ($withCounts || $withDetails) {
            $payload['question_count'] = $this->exams->countQuestions((int) $row->id);
        }
        if ($withDetails) {
            $payload['questions'] = array();
            foreach ($this->exams->listQuestions((int) $row->id) as $q) {
                $payload['questions'][] = $this->examQuestionToArray($q);
            }
            $payload['assignments'] = array();
            foreach ($this->exams->listAssignments((int) $row->id) as $a) {
                $payload['assignments'][] = $this->assignmentToArray($a);
            }
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function examQuestionToArray(object $row): array
    {
        return array(
            'exam_question_id' => (int) ($row->exam_question_id ?? $row->id ?? 0),
            'exam_id' => (int) $row->exam_id,
            'question_id' => (int) $row->question_id,
            'sort_order' => (int) $row->sort_order,
            'score' => (float) $row->score,
            'stem' => isset($row->stem) ? (string) $row->stem : null,
            'type' => isset($row->type) ? (string) $row->type : null,
            'subject_id' => isset($row->subject_id) && $row->subject_id !== null ? (int) $row->subject_id : null,
            'topic_id' => isset($row->topic_id) && $row->topic_id !== null ? (int) $row->topic_id : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentToArray(object $row): array
    {
        return array(
            'id' => (int) $row->id,
            'exam_id' => (int) $row->exam_id,
            'teacher_id' => (int) $row->teacher_id,
            'class_id' => $row->class_id !== null ? (int) $row->class_id : null,
            'student_id' => $row->student_id !== null ? (int) $row->student_id : null,
            'created_at' => (string) $row->created_at,
        );
    }

    private function generateSlug(string $title): string
    {
        $base = sanitize_title($title);
        if ($base === '') {
            $base = 'exam';
        }

        return $base . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
    }

    private function ensureUniqueSlug(string $slug): string
    {
        $candidate = $slug;
        $i = 1;
        while ($this->exams->findBySlug($candidate) !== null) {
            $candidate = $slug . '-' . $i;
            ++$i;
        }

        return $candidate;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function nullableId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    private function nullableDateTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $value = trim((string) $value);
        $ts = strtotime($value);

        return $ts === false ? null : gmdate('Y-m-d H:i:s', $ts);
    }
}
