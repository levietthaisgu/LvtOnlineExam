<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Library;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Core\Config;
use LVT\OnlineExam\Database\Repositories\QuestionRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use LVT\OnlineExam\Modules\Questions\QuestionService;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class PublicLibraryService
{
    private QuestionService $questions;

    private QuestionRepository $repo;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    private ActivityLogService $logs;

    public function __construct(
        ?QuestionService $questions = null,
        ?QuestionRepository $repo = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null,
        ?ActivityLogService $logs = null
    ) {
        $this->questions = $questions ?? new QuestionService();
        $this->repo = $repo ?? new QuestionRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
        $this->logs = $logs ?? new ActivityLogService();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function browse(
        int $page = 1,
        int $perPage = 20,
        string $search = '',
        string $type = '',
        ?int $subjectId = null,
        ?int $topicId = null,
        string $difficulty = '',
        string $orderBy = 'newest'
    ): array|WP_Error {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->repo->listForTeacher(
            $teacherId,
            true,
            $page,
            $perPage,
            $search,
            $type,
            '',
            $subjectId,
            $topicId,
            array(
                'library_only' => true,
                'difficulty' => $difficulty,
                'order_by' => $orderBy,
            )
        );

        $items = array();
        foreach ($result['items'] as $row) {
            $items[] = $this->libraryCard($row, false);
        }

        return array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * Preview for teachers — includes answers.
     *
     * @return array<string, mixed>|WP_Error
     */
    public function preview(int $questionId): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $row = $this->repo->find($questionId);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $isOwner = (int) $row->teacher_id === $teacherId;
        $isPublicApproved = (string) ($row->visibility ?? 'private') === 'public'
            && (string) ($row->moderation_status ?? '') === 'approved';
        if (!$isOwner && !$isPublicApproved && !$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Question is not available in the library.', 'lvt-online-exam'), array('status' => 403));
        }

        return $this->libraryCard($row, true);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function copyToBank(int $questionId): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $source = $this->repo->find($questionId);
        if ($source === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $isPublicApproved = (string) ($source->visibility ?? '') === 'public'
            && (string) ($source->moderation_status ?? '') === 'approved';
        if (!$isPublicApproved && !$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Only approved public questions can be copied.', 'lvt-online-exam'), array('status' => 403));
        }

        // Do not use QuestionService::get() — ownership blocks non-owners.
        $detail = $this->libraryCard($source, true);

        $options = array();
        foreach ($detail['options'] ?? array() as $opt) {
            $options[] = array(
                'label' => $opt['label'] ?? null,
                'content' => $opt['content'] ?? '',
                'is_correct' => !empty($opt['is_correct']),
                'sort_order' => $opt['sort_order'] ?? 0,
            );
        }

        $created = $this->questions->create(array(
            'stem' => $detail['stem'],
            'type' => $detail['type'],
            'explanation' => $detail['explanation'] ?? null,
            'default_score' => $detail['default_score'] ?? 1,
            'difficulty' => $detail['difficulty'] ?? null,
            'subject_id' => null, // subjects are per-teacher; leave unset
            'topic_id' => null,
            'settings' => $detail['settings'] ?? null,
            'options' => $options,
            'visibility' => 'private',
            'moderation_status' => 'none',
            'source_question_id' => (int) $source->id,
            'source_teacher_id' => (int) $source->teacher_id,
        ));

        if ($created instanceof WP_Error) {
            return $created;
        }

        $this->logs->record('library.copy', null, array(
            'source_question_id' => (int) $source->id,
            'source_teacher_id' => (int) $source->teacher_id,
            'new_question_id' => (int) $created['id'],
            'result' => 'ok',
        ));

        return $created;
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function setVisibility(int $questionId, string $visibility): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::QUESTIONS, $questionId);
        if ($owned !== true) {
            return $owned;
        }
        if (!in_array($visibility, array('private', 'public'), true)) {
            return new WP_Error('loe_invalid', __('visibility must be private or public.', 'lvt-online-exam'), array('status' => 400));
        }

        $row = $this->repo->find($questionId);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array('visibility' => $visibility);
        if ($visibility === 'private') {
            $data['moderation_status'] = 'none';
            $data['published_at'] = null;
            $data['moderated_by'] = null;
            $data['moderated_at'] = null;
            $data['moderation_note'] = null;
        } else {
            $manual = !empty(Config::settings()['public_library_manual_moderation']);
            if ($manual) {
                $data['moderation_status'] = 'pending';
                $data['published_at'] = null;
            } else {
                $data['moderation_status'] = 'approved';
                $data['published_at'] = gmdate('Y-m-d H:i:s');
                $data['moderated_by'] = $this->auth->currentTeacherId();
                $data['moderated_at'] = gmdate('Y-m-d H:i:s');
            }
        }

        $this->repo->updateRow($questionId, $data);
        $this->logs->record('question.visibility', null, array(
            'question_id' => $questionId,
            'visibility' => $visibility,
            'moderation_status' => $data['moderation_status'],
            'result' => 'ok',
        ));

        return $this->questions->get($questionId);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function moderate(int $questionId, string $decision, string $note = ''): array|WP_Error
    {
        if (!$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Super Admin only.', 'lvt-online-exam'), array('status' => 403));
        }
        if (!in_array($decision, array('approved', 'rejected', 'hidden'), true)) {
            return new WP_Error('loe_invalid', __('Invalid moderation decision.', 'lvt-online-exam'), array('status' => 400));
        }

        $row = $this->repo->find($questionId);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Question not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array(
            'moderation_status' => $decision,
            'moderated_by' => $this->auth->currentTeacherId(),
            'moderated_at' => gmdate('Y-m-d H:i:s'),
            'moderation_note' => $note !== '' ? sanitize_textarea_field($note) : null,
        );
        if ($decision === 'approved') {
            $data['visibility'] = 'public';
            $data['published_at'] = gmdate('Y-m-d H:i:s');
        }
        if ($decision === 'hidden' || $decision === 'rejected') {
            // Keep visibility public flag for owner view, but hide from library via moderation_status.
            $data['published_at'] = null;
        }

        $this->repo->updateRow($questionId, $data);
        $this->logs->record('question.moderate', null, array(
            'question_id' => $questionId,
            'decision' => $decision,
            'note' => $note !== '' ? $note : null,
            'result' => 'ok',
        ));

        return $this->questions->get($questionId);
    }

    /**
     * @return array<string, mixed>
     */
    private function libraryCard(object $row, bool $withAnswers): array
    {
        $owner = get_user_by('id', (int) $row->teacher_id);
        $payload = array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'teacher_name' => $owner ? $owner->display_name : null,
            'type' => (string) $row->type,
            'stem' => (string) $row->stem,
            'difficulty' => $row->difficulty !== null ? (string) $row->difficulty : null,
            'default_score' => (float) $row->default_score,
            'subject_id' => $row->subject_id !== null ? (int) $row->subject_id : null,
            'topic_id' => $row->topic_id !== null ? (int) $row->topic_id : null,
            'visibility' => (string) ($row->visibility ?? 'private'),
            'moderation_status' => (string) ($row->moderation_status ?? 'none'),
            'published_at' => $row->published_at !== null ? (string) $row->published_at : null,
            'created_at' => (string) $row->created_at,
        );

        if ($withAnswers) {
            $settings = null;
            if (!empty($row->settings_json)) {
                $decoded = json_decode((string) $row->settings_json, true);
                $settings = is_array($decoded) ? $decoded : null;
            }
            $payload['explanation'] = $row->explanation !== null ? (string) $row->explanation : null;
            $payload['settings'] = $settings;
            $payload['options'] = array();
            foreach ($this->repo->listOptions((int) $row->id) as $opt) {
                $payload['options'][] = array(
                    'id' => (int) $opt->id,
                    'label' => $opt->label !== null ? (string) $opt->label : null,
                    'content' => (string) $opt->content,
                    'is_correct' => (int) $opt->is_correct === 1,
                    'sort_order' => (int) $opt->sort_order,
                );
            }
        } else {
            // List cards: options without correctness.
            $payload['option_count'] = $this->repo->countOptions((int) $row->id);
            $payload['options'] = array();
            foreach ($this->repo->listOptions((int) $row->id) as $opt) {
                $payload['options'][] = array(
                    'id' => (int) $opt->id,
                    'label' => $opt->label !== null ? (string) $opt->label : null,
                    'content' => (string) $opt->content,
                );
            }
        }

        return $payload;
    }
}
