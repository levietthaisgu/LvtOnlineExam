<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\ImportExport;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\ClassRepository;
use LVT\OnlineExam\Database\Repositories\ImportLogRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Grading\GradingService;
use LVT\OnlineExam\Modules\Questions\QuestionService;
use LVT\OnlineExam\Modules\Students\StudentService;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class ImportExportService
{
    private StudentService $students;

    private QuestionService $questions;

    private GradingService $grading;

    private ClassRepository $classes;

    private ImportLogRepository $logs;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?StudentService $students = null,
        ?QuestionService $questions = null,
        ?GradingService $grading = null,
        ?ClassRepository $classes = null,
        ?ImportLogRepository $logs = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->students = $students ?? new StudentService();
        $this->questions = $questions ?? new QuestionService();
        $this->grading = $grading ?? new GradingService();
        $this->classes = $classes ?? new ClassRepository();
        $this->logs = $logs ?? new ImportLogRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{filename: string, csv: string, columns: list<string>}
     */
    public function studentsTemplate(): array
    {
        $header = array('full_name', 'student_code', 'email', 'phone', 'class_code');
        $rows = array(
            array('Nguyễn Văn A', 'HS001', 'a@example.com', '', '10A1'),
            array('Trần Thị B', 'HS002', '', '0901234567', ''),
        );

        return array(
            'filename' => 'loe-students-template.csv',
            'csv' => Csv::stringify($header, $rows),
            'columns' => $header,
        );
    }

    /**
     * @return array{filename: string, csv: string, columns: list<string>}
     */
    public function questionsTemplate(): array
    {
        $header = array(
            'stem',
            'type',
            'default_score',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'correct',
            'accepted_answers',
        );
        $rows = array(
            array('2 + 2 = ?', 'multiple', '1', '3', '4', '5', '', 'B', ''),
            array('Trái Đất quay quanh Mặt Trời.', 'true_false', '1', 'Đúng', 'Sai', '', '', 'A', ''),
            array('Thủ đô Việt Nam là?', 'fill', '1', '', '', '', '', '', 'Hà Nội|Ha Noi'),
            array('Chọn số chẵn', 'multi', '1', '1', '2', '3', '4', 'B;D', ''),
            array('Giải thích phép cộng', 'essay', '2', '', '', '', '', '', ''),
        );

        return array(
            'filename' => 'loe-questions-template.csv',
            'csv' => Csv::stringify($header, $rows),
            'columns' => $header,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function importStudents(string $csv, string $filename = 'students.csv'): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $parsed = $this->parseTable($csv, array('full_name'));
        if ($parsed instanceof WP_Error) {
            return $this->failLog('students', $filename, $teacherId, $parsed);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = array();

        foreach ($parsed['rows'] as $index => $row) {
            $line = $index + 2; // header + 1-based
            $fullName = trim((string) ($row['full_name'] ?? ''));
            if ($fullName === '') {
                ++$skipped;
                $errors[] = array('line' => $line, 'message' => 'full_name required');
                continue;
            }

            $code = $this->nullable($row['student_code'] ?? null);
            $classCode = $this->nullable($row['class_code'] ?? null);
            $classId = null;
            if ($classCode !== null) {
                $class = $this->classes->findByCode($teacherId, $classCode);
                if ($class === null && !$this->auth->isSuperAdmin()) {
                    ++$skipped;
                    $errors[] = array('line' => $line, 'message' => 'unknown class_code: ' . $classCode);
                    continue;
                }
                if ($class === null) {
                    // Super admin: try any class with that code for this teacher first already failed.
                    ++$skipped;
                    $errors[] = array('line' => $line, 'message' => 'unknown class_code: ' . $classCode);
                    continue;
                }
                $classId = (int) $class->id;
            }

            $payload = array(
                'full_name' => $fullName,
                'student_code' => $code,
                'email' => $this->nullable($row['email'] ?? null),
                'phone' => $this->nullable($row['phone'] ?? null),
            );
            if ($classId !== null) {
                $payload['class_id'] = $classId;
            }

            if ($code !== null) {
                $byCode = $this->findStudentByCode($teacherId, $code);
                if ($byCode !== null) {
                    $result = $this->students->update((int) $byCode->id, $payload);
                    if ($result instanceof WP_Error) {
                        ++$skipped;
                        $errors[] = array('line' => $line, 'message' => $result->get_error_message());
                        continue;
                    }
                    if ($classId !== null) {
                        $enroll = $this->students->enroll($classId, (int) $byCode->id);
                        if ($enroll instanceof WP_Error) {
                            $errors[] = array('line' => $line, 'message' => $enroll->get_error_message());
                        }
                    }
                    ++$updated;
                    continue;
                }
            }

            $result = $this->students->create($payload);
            if ($result instanceof WP_Error) {
                ++$skipped;
                $errors[] = array('line' => $line, 'message' => $result->get_error_message());
                continue;
            }
            ++$created;
        }

        $summary = array(
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
            'rows' => count($parsed['rows']),
        );
        $status = $skipped > 0 && $created === 0 && $updated === 0 ? 'failed' : ($skipped > 0 ? 'partial' : 'success');
        $logId = $this->writeLog($teacherId, 'students', $filename, $status, $summary);

        return array(
            'type' => 'students',
            'status' => $status,
            'log_id' => $logId,
            'summary' => $summary,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function importQuestions(string $csv, string $filename = 'questions.csv'): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $parsed = $this->parseTable($csv, array('stem', 'type'));
        if ($parsed instanceof WP_Error) {
            return $this->failLog('questions', $filename, $teacherId, $parsed);
        }

        $created = 0;
        $skipped = 0;
        $errors = array();

        foreach ($parsed['rows'] as $index => $row) {
            $line = $index + 2;
            $payload = $this->mapQuestionRow($row);
            if ($payload instanceof WP_Error) {
                ++$skipped;
                $errors[] = array('line' => $line, 'message' => $payload->get_error_message());
                continue;
            }
            $result = $this->questions->create($payload);
            if ($result instanceof WP_Error) {
                ++$skipped;
                $errors[] = array('line' => $line, 'message' => $result->get_error_message());
                continue;
            }
            ++$created;
        }

        $summary = array(
            'created' => $created,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 50),
            'rows' => count($parsed['rows']),
        );
        $status = $created === 0 ? 'failed' : ($skipped > 0 ? 'partial' : 'success');
        $logId = $this->writeLog($teacherId, 'questions', $filename, $status, $summary);

        return array(
            'type' => 'questions',
            'status' => $status,
            'log_id' => $logId,
            'summary' => $summary,
        );
    }

    /**
     * @return array{filename: string, csv: string, total: int}|WP_Error
     */
    public function exportExamResults(int $examId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::EXAMS, $examId);
        if ($owned !== true) {
            return $owned;
        }

        $header = array(
            'attempt_id',
            'student_name',
            'student_code',
            'student_class_label',
            'status',
            'score_total',
            'score_max',
            'percent',
            'result_status',
            'pending_essays',
            'submitted_at',
        );
        $rows = array();
        $page = 1;
        $total = 0;
        do {
            $list = $this->grading->listAttempts($examId, $page, 100);
            if ($list instanceof WP_Error) {
                return $list;
            }
            $total = $list['total'];
            foreach ($list['items'] as $item) {
                $result = $item['result'] ?? null;
                $rows[] = array(
                    $item['id'],
                    $item['student_name'],
                    $item['student_code'],
                    $item['student_class_label'],
                    $item['status'],
                    is_array($result) ? $result['score_total'] : '',
                    is_array($result) ? $result['score_max'] : '',
                    is_array($result) ? $result['percent'] : '',
                    is_array($result) ? $result['status'] : '',
                    $item['pending_essays'] ?? 0,
                    $item['submitted_at'],
                );
            }
            ++$page;
        } while (count($rows) < $total);

        return array(
            'filename' => 'loe-exam-' . $examId . '-results.csv',
            'csv' => Csv::stringify($header, $rows),
            'total' => $total,
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listLogs(int $page = 1, int $perPage = 20): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->logs->listForTeacher($teacherId, $this->auth->isSuperAdmin(), $page, $perPage);
        $items = array();
        foreach ($result['items'] as $row) {
            $summary = null;
            if (!empty($row->summary_json)) {
                $decoded = json_decode((string) $row->summary_json, true);
                $summary = is_array($decoded) ? $decoded : null;
            }
            $items[] = array(
                'id' => (int) $row->id,
                'teacher_id' => (int) $row->teacher_id,
                'type' => (string) $row->type,
                'filename' => $row->filename !== null ? (string) $row->filename : null,
                'status' => (string) $row->status,
                'summary' => $summary,
                'created_at' => (string) $row->created_at,
            );
        }

        return array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @param list<string> $required
     * @return array{header: list<string>, rows: list<array<string, string>}>|WP_Error
     */
    private function parseTable(string $csv, array $required): array|WP_Error
    {
        $table = Csv::parse($csv);
        if ($table === array()) {
            return new WP_Error('loe_invalid', __('CSV is empty.', 'lvt-online-exam'), array('status' => 400));
        }
        $header = array_map(static fn (string $h): string => strtolower(trim($h)), $table[0]);
        foreach ($required as $col) {
            if (!in_array($col, $header, true)) {
                return new WP_Error(
                    'loe_invalid',
                    sprintf(
                        /* translators: %s: column name */
                        __('Missing required CSV column: %s', 'lvt-online-exam'),
                        $col
                    ),
                    array('status' => 400)
                );
            }
        }

        $rows = array();
        for ($i = 1, $n = count($table); $i < $n; ++$i) {
            if ($this->rowEmpty($table[$i])) {
                continue;
            }
            $rows[] = Csv::associate($header, $table[$i]);
        }

        return array(
            'header' => $header,
            'rows' => $rows,
        );
    }

    /**
     * @param list<string> $row
     */
    private function rowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, string> $row
     * @return array<string, mixed>|WP_Error
     */
    private function mapQuestionRow(array $row): array|WP_Error
    {
        $stem = trim((string) ($row['stem'] ?? ''));
        $type = strtolower(trim((string) ($row['type'] ?? '')));
        if ($stem === '' || $type === '') {
            return new WP_Error('loe_invalid', __('stem and type are required.', 'lvt-online-exam'));
        }
        if (!in_array($type, QuestionService::TYPES, true)) {
            return new WP_Error('loe_invalid', __('Unsupported question type.', 'lvt-online-exam'));
        }

        $payload = array(
            'stem' => $stem,
            'type' => $type,
            'default_score' => isset($row['default_score']) && $row['default_score'] !== ''
                ? (float) $row['default_score']
                : 1,
            'status' => 'active',
        );

        if ($type === 'fill') {
            $accepted = array();
            $raw = (string) ($row['accepted_answers'] ?? '');
            foreach (preg_split('/[|;]/', $raw) ?: array() as $ans) {
                $ans = trim((string) $ans);
                if ($ans !== '') {
                    $accepted[] = $ans;
                }
            }
            $payload['settings'] = array('accepted_answers' => $accepted);
            $payload['options'] = array();

            return $payload;
        }

        if ($type === 'essay') {
            $payload['options'] = array();

            return $payload;
        }

        $labels = array('A', 'B', 'C', 'D');
        $options = array();
        foreach ($labels as $label) {
            $key = 'option_' . strtolower($label);
            $content = trim((string) ($row[$key] ?? ''));
            if ($content === '') {
                continue;
            }
            $options[] = array(
                'label' => $label,
                'content' => $content,
                'is_correct' => false,
            );
        }

        $correctRaw = strtoupper(trim((string) ($row['correct'] ?? '')));
        $correctSet = array();
        foreach (preg_split('/[;,|]/', $correctRaw) ?: array() as $c) {
            $c = trim((string) $c);
            if ($c !== '') {
                $correctSet[] = $c;
            }
        }
        if ($correctSet === array()) {
            return new WP_Error('loe_invalid', __('correct column is required for this type.', 'lvt-online-exam'));
        }

        $marked = 0;
        foreach ($options as &$opt) {
            if (in_array((string) $opt['label'], $correctSet, true)) {
                $opt['is_correct'] = true;
                ++$marked;
            }
        }
        unset($opt);

        if ($marked === 0) {
            return new WP_Error('loe_invalid', __('correct does not match any option.', 'lvt-online-exam'));
        }

        $payload['options'] = $options;

        return $payload;
    }

    private function findStudentByCode(int $teacherId, string $code): ?object
    {
        $repo = new \LVT\OnlineExam\Database\Repositories\StudentRepository();

        return $repo->findByCode($teacherId, $code);
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param array<string, mixed> $summary
     */
    private function writeLog(int $teacherId, string $type, string $filename, string $status, array $summary): int
    {
        return $this->logs->create(array(
            'teacher_id' => $teacherId,
            'type' => $type,
            'filename' => substr($filename, 0, 255),
            'status' => $status,
            'summary_json' => wp_json_encode($summary),
        ));
    }

    private function failLog(string $type, string $filename, int $teacherId, WP_Error $error): WP_Error
    {
        $this->writeLog($teacherId, $type, $filename, 'failed', array(
            'created' => 0,
            'skipped' => 0,
            'errors' => array(array('line' => 0, 'message' => $error->get_error_message())),
        ));

        return $error;
    }
}
