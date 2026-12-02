<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Questions;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\QuestionRepository;
use LVT\OnlineExam\Database\Repositories\TopicRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class QuestionService
{
    public const TYPES = array('multiple', 'true_false', 'fill', 'multi', 'essay');

    private QuestionRepository $questions;

    private TopicRepository $topics;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?QuestionRepository $questions = null,
        ?TopicRepository $topics = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->questions = $questions ?? new QuestionRepository();
        $this->topics = $topics ?? new TopicRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(
        int $page = 1,
        int $perPage = 20,
        string $search = '',
        string $type = '',
        string $status = '',
        ?int $subjectId = null,
        ?int $topicId = null,
        array $filters = array()
    ): array|WP_Error {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->questions->listForTeacher(
            $teacherId,
            $this->auth->isSuperAdmin(),
            $page,
            $perPage,
            $search,
            $type,
            $status,
            $subjectId,
            $topicId,
            $filters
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
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->questions->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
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

        $validated = $this->validatePayload($input, $teacherId, null);
        if ($validated instanceof WP_Error) {
            return $validated;
        }

        $id = $this->questions->create($validated['question']);
        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Could not create question.', 'lvt-online-exam'), array('status' => 500));
        }

        if ($validated['options'] !== null) {
            $optResult = $this->replaceOptions($id, $teacherId, (string) $validated['question']['type'], $validated['options']);
            if ($optResult instanceof WP_Error) {
                $this->questions->deleteRow($id);

                return $optResult;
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
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->questions->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $validated = $this->validatePayload($input, (int) $row->teacher_id, $row);
        if ($validated instanceof WP_Error) {
            return $validated;
        }

        if ($validated['question'] !== array()) {
            $this->questions->updateRow($id, $validated['question']);
        }

        if ($validated['options'] !== null) {
            $type = (string) ($validated['question']['type'] ?? $row->type);
            $optResult = $this->replaceOptions($id, (int) $row->teacher_id, $type, $validated['options']);
            if ($optResult instanceof WP_Error) {
                return $optResult;
            }
        }

        return $this->get($id);
    }

    public function delete(int $id): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->questions->deleteRow($id);

        return true;
    }

    /**
     * @return list<array<string, mixed>>|WP_Error
     */
    public function listOptions(int $questionId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $questionId);
        if ($owned !== true) {
            return $owned;
        }

        $items = array();
        foreach ($this->questions->listOptions($questionId) as $row) {
            $items[] = $this->optionToArray($row);
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function addOption(int $questionId, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $questionId);
        if ($owned !== true) {
            return $owned;
        }

        $question = $this->questions->find($questionId);
        if ($question === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        if (!in_array((string) $question->type, array('multiple', 'multi', 'true_false'), true)) {
            return new WP_Error('loe_invalid', __('This question type does not use options.', 'lvt-online-exam'), array('status' => 400));
        }

        $content = trim((string) ($input['content'] ?? ''));
        if ($content === '') {
            return new WP_Error('loe_invalid', __('Option content is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $optionId = $this->questions->createOption(array(
            'question_id' => $questionId,
            'teacher_id' => (int) $question->teacher_id,
            'label' => $this->nullableString($input['label'] ?? null),
            'content' => $content,
            'is_correct' => !empty($input['is_correct']) ? 1 : 0,
            'sort_order' => isset($input['sort_order']) ? (int) $input['sort_order'] : $this->questions->countOptions($questionId),
        ));

        if ($optionId <= 0) {
            return new WP_Error('loe_db_error', __('Could not create option.', 'lvt-online-exam'), array('status' => 500));
        }

        $row = $this->questions->findOption($optionId);

        return $row ? $this->optionToArray($row) : new WP_Error('loe_db_error', __('Option created but not found.', 'lvt-online-exam'), array('status' => 500));
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function updateOption(int $questionId, int $optionId, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $questionId);
        if ($owned !== true) {
            return $owned;
        }

        $option = $this->questions->findOption($optionId);
        if ($option === null || (int) $option->question_id !== $questionId) {
            return new WP_Error('loe_not_found', __('Option not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array();
        if (array_key_exists('content', $input)) {
            $content = trim((string) $input['content']);
            if ($content === '') {
                return new WP_Error('loe_invalid', __('Option content is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['content'] = $content;
        }
        if (array_key_exists('label', $input)) {
            $data['label'] = $this->nullableString($input['label']);
        }
        if (array_key_exists('is_correct', $input)) {
            $data['is_correct'] = !empty($input['is_correct']) ? 1 : 0;
        }
        if (array_key_exists('sort_order', $input)) {
            $data['sort_order'] = (int) $input['sort_order'];
        }

        if ($data !== array()) {
            $this->questions->updateOption($optionId, $data);
        }

        $row = $this->questions->findOption($optionId);

        return $row ? $this->optionToArray($row) : new WP_Error('loe_not_found', __('Option not found.', 'lvt-online-exam'), array('status' => 404));
    }

    public function deleteOption(int $questionId, int $optionId): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $questionId);
        if ($owned !== true) {
            return $owned;
        }

        $option = $this->questions->findOption($optionId);
        if ($option === null || (int) $option->question_id !== $questionId) {
            return new WP_Error('loe_not_found', __('Option not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $this->questions->deleteOption($optionId);

        return true;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{question: array<string, mixed>, options: list<array<string, mixed>>|null}|WP_Error
     */
    private function validatePayload(array $input, int $teacherId, ?object $existing): array|WP_Error
    {
        $isCreate = $existing === null;
        $data = array();

        if ($isCreate || array_key_exists('stem', $input)) {
            $stem = trim((string) ($input['stem'] ?? ''));
            if ($stem === '') {
                return new WP_Error('loe_invalid', __('Question stem is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['stem'] = $stem;
        }

        if ($isCreate || array_key_exists('type', $input)) {
            $type = strtolower(trim((string) ($input['type'] ?? ($existing->type ?? ''))));
            if (!in_array($type, self::TYPES, true)) {
                return new WP_Error('loe_invalid', __('Invalid question type.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['type'] = $type;
        }

        if ($isCreate) {
            $data['teacher_id'] = $teacherId;
        }

        if ($isCreate || array_key_exists('subject_id', $input)) {
            $subjectId = isset($input['subject_id']) && $input['subject_id'] !== '' && $input['subject_id'] !== null
                ? (int) $input['subject_id']
                : null;
            if ($subjectId !== null && $subjectId > 0) {
                $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $subjectId);
                if ($owned !== true) {
                    return $owned;
                }
                $data['subject_id'] = $subjectId;
            } else {
                $data['subject_id'] = null;
            }
        }

        if ($isCreate || array_key_exists('topic_id', $input)) {
            $topicId = isset($input['topic_id']) && $input['topic_id'] !== '' && $input['topic_id'] !== null
                ? (int) $input['topic_id']
                : null;
            if ($topicId !== null && $topicId > 0) {
                $owned = $this->ownership->assertOwned(TableNames::TOPICS, $topicId);
                if ($owned !== true) {
                    return $owned;
                }
                $topic = $this->topics->find($topicId);
                if ($topic === null) {
                    return new WP_Error('loe_not_found', __('Topic not found.', 'lvt-online-exam'), array('status' => 404));
                }
                $subjectId = $data['subject_id'] ?? ($existing->subject_id ?? null);
                if ($subjectId !== null && (int) $topic->subject_id !== (int) $subjectId) {
                    return new WP_Error('loe_invalid', __('Topic must belong to the selected subject.', 'lvt-online-exam'), array('status' => 400));
                }
                if ($subjectId === null) {
                    $data['subject_id'] = (int) $topic->subject_id;
                }
                $data['topic_id'] = $topicId;
            } else {
                $data['topic_id'] = null;
            }
        }

        if ($isCreate || array_key_exists('explanation', $input)) {
            $data['explanation'] = $this->nullableString($input['explanation'] ?? null);
        }
        if ($isCreate || array_key_exists('default_score', $input)) {
            $score = isset($input['default_score']) ? (float) $input['default_score'] : 1.0;
            if ($score < 0) {
                return new WP_Error('loe_invalid', __('default_score must be >= 0.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['default_score'] = number_format($score, 2, '.', '');
        }
        if ($isCreate || array_key_exists('difficulty', $input)) {
            $data['difficulty'] = $this->nullableString($input['difficulty'] ?? null);
        }
        if ($isCreate || array_key_exists('status', $input)) {
            $status = strtolower(trim((string) ($input['status'] ?? 'active')));
            $data['status'] = in_array($status, array('active', 'archived'), true) ? $status : 'active';
        }
        if ($isCreate) {
            $data['visibility'] = 'private';
            $data['moderation_status'] = 'none';
        }
        if (array_key_exists('visibility', $input) && !$isCreate) {
            // Visibility changes go through PublicLibraryService::setVisibility.
        }
        if ($isCreate && array_key_exists('visibility', $input)) {
            $vis = strtolower(trim((string) $input['visibility']));
            $data['visibility'] = $vis === 'public' ? 'public' : 'private';
            if ($data['visibility'] === 'public') {
                $manual = !empty(\LVT\OnlineExam\Core\Config::settings()['public_library_manual_moderation']);
                $data['moderation_status'] = $manual ? 'pending' : 'approved';
                $data['published_at'] = $manual ? null : gmdate('Y-m-d H:i:s');
            } else {
                $data['moderation_status'] = 'none';
            }
        }
        if ($isCreate && isset($input['source_question_id'])) {
            $data['source_question_id'] = (int) $input['source_question_id'] ?: null;
        }
        if ($isCreate && isset($input['source_teacher_id'])) {
            $data['source_teacher_id'] = (int) $input['source_teacher_id'] ?: null;
        }
        if ($isCreate && isset($input['moderation_status']) && $data['visibility'] === 'private') {
            $data['moderation_status'] = 'none';
        }
        if ($isCreate || array_key_exists('settings', $input) || array_key_exists('settings_json', $input)) {
            $settings = $input['settings'] ?? $input['settings_json'] ?? null;
            $encoded = $this->encodeSettings($settings);
            if ($encoded instanceof WP_Error) {
                return $encoded;
            }
            $data['settings_json'] = $encoded;
        }

        $options = null;
        if (array_key_exists('options', $input)) {
            if (!is_array($input['options'])) {
                return new WP_Error('loe_invalid', __('options must be an array.', 'lvt-online-exam'), array('status' => 400));
            }
            $options = $input['options'];
        } elseif ($isCreate) {
            $options = array();
        }

        $type = (string) ($data['type'] ?? ($existing->type ?? ''));
        if ($options !== null) {
            $check = $this->validateOptionsForType($type, $options, $isCreate);
            if ($check instanceof WP_Error) {
                return $check;
            }
        }

        return array(
            'question' => $data,
            'options' => $options,
        );
    }

    /**
     * @param list<array<string, mixed>> $options
     */
    private function validateOptionsForType(string $type, array $options, bool $isCreate): true|WP_Error
    {
        if (in_array($type, array('essay', 'fill'), true)) {
            if ($options !== array()) {
                return new WP_Error('loe_invalid', __('This question type does not use options.', 'lvt-online-exam'), array('status' => 400));
            }

            return true;
        }

        if (in_array($type, array('multiple', 'multi', 'true_false'), true)) {
            if ($isCreate && count($options) < 2) {
                return new WP_Error('loe_invalid', __('At least two options are required.', 'lvt-online-exam'), array('status' => 400));
            }
            $correct = 0;
            foreach ($options as $opt) {
                if (!is_array($opt)) {
                    return new WP_Error('loe_invalid', __('Each option must be an object.', 'lvt-online-exam'), array('status' => 400));
                }
                if (trim((string) ($opt['content'] ?? '')) === '') {
                    return new WP_Error('loe_invalid', __('Option content is required.', 'lvt-online-exam'), array('status' => 400));
                }
                if (!empty($opt['is_correct'])) {
                    ++$correct;
                }
            }
            if ($type === 'multiple' && $correct !== 1 && ($isCreate || $options !== array())) {
                return new WP_Error('loe_invalid', __('Exactly one correct option is required for multiple choice.', 'lvt-online-exam'), array('status' => 400));
            }
            if ($type === 'multi' && $correct < 1 && ($isCreate || $options !== array())) {
                return new WP_Error('loe_invalid', __('At least one correct option is required for multi-select.', 'lvt-online-exam'), array('status' => 400));
            }
            if ($type === 'true_false' && count($options) !== 2 && ($isCreate || $options !== array())) {
                return new WP_Error('loe_invalid', __('True/false questions need exactly two options.', 'lvt-online-exam'), array('status' => 400));
            }
            if ($type === 'true_false' && $correct !== 1 && ($isCreate || $options !== array())) {
                return new WP_Error('loe_invalid', __('Exactly one correct option is required for true/false.', 'lvt-online-exam'), array('status' => 400));
            }
        }

        return true;
    }

    /**
     * @param list<array<string, mixed>> $options
     */
    private function replaceOptions(int $questionId, int $teacherId, string $type, array $options): true|WP_Error
    {
        if (in_array($type, array('essay', 'fill'), true)) {
            $this->questions->deleteOptionsForQuestion($questionId);

            return true;
        }

        $this->questions->deleteOptionsForQuestion($questionId);
        $order = 0;
        foreach ($options as $opt) {
            $this->questions->createOption(array(
                'question_id' => $questionId,
                'teacher_id' => $teacherId,
                'label' => $this->nullableString($opt['label'] ?? null),
                'content' => trim((string) $opt['content']),
                'is_correct' => !empty($opt['is_correct']) ? 1 : 0,
                'sort_order' => isset($opt['sort_order']) ? (int) $opt['sort_order'] : $order,
            ));
            ++$order;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row, bool $withOptions, bool $withCount): array
    {
        $settings = null;
        if (!empty($row->settings_json)) {
            $decoded = json_decode((string) $row->settings_json, true);
            $settings = is_array($decoded) ? $decoded : null;
        }

        $payload = array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'subject_id' => $row->subject_id !== null ? (int) $row->subject_id : null,
            'topic_id' => $row->topic_id !== null ? (int) $row->topic_id : null,
            'type' => (string) $row->type,
            'stem' => (string) $row->stem,
            'explanation' => $row->explanation !== null ? (string) $row->explanation : null,
            'default_score' => (float) $row->default_score,
            'difficulty' => $row->difficulty !== null ? (string) $row->difficulty : null,
            'status' => (string) $row->status,
            'visibility' => isset($row->visibility) ? (string) $row->visibility : 'private',
            'moderation_status' => isset($row->moderation_status) ? (string) $row->moderation_status : 'none',
            'published_at' => isset($row->published_at) && $row->published_at !== null ? (string) $row->published_at : null,
            'moderated_by' => isset($row->moderated_by) && $row->moderated_by !== null ? (int) $row->moderated_by : null,
            'moderated_at' => isset($row->moderated_at) && $row->moderated_at !== null ? (string) $row->moderated_at : null,
            'moderation_note' => isset($row->moderation_note) && $row->moderation_note !== null ? (string) $row->moderation_note : null,
            'source_question_id' => isset($row->source_question_id) && $row->source_question_id !== null ? (int) $row->source_question_id : null,
            'source_teacher_id' => isset($row->source_teacher_id) && $row->source_teacher_id !== null ? (int) $row->source_teacher_id : null,
            'settings' => $settings,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );

        if ($withCount) {
            $payload['option_count'] = $this->questions->countOptions((int) $row->id);
        }
        if ($withOptions) {
            $payload['options'] = array();
            foreach ($this->questions->listOptions((int) $row->id) as $opt) {
                $payload['options'][] = $this->optionToArray($opt);
            }
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function optionToArray(object $row): array
    {
        return array(
            'id' => (int) $row->id,
            'question_id' => (int) $row->question_id,
            'teacher_id' => (int) $row->teacher_id,
            'label' => $row->label !== null ? (string) $row->label : null,
            'content' => (string) $row->content,
            'is_correct' => (int) $row->is_correct === 1,
            'sort_order' => (int) $row->sort_order,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );
    }

    private function encodeSettings(mixed $settings): string|null|WP_Error
    {
        if ($settings === null || $settings === '') {
            return null;
        }
        if (is_string($settings)) {
            $decoded = json_decode($settings, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                return new WP_Error('loe_invalid', __('settings must be a JSON object.', 'lvt-online-exam'), array('status' => 400));
            }
            $settings = $decoded;
        }
        if (!is_array($settings)) {
            return new WP_Error('loe_invalid', __('settings must be an object.', 'lvt-online-exam'), array('status' => 400));
        }

        return wp_json_encode($settings);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
