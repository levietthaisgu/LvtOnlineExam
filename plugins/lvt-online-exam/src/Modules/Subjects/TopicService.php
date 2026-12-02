<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Subjects;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\SubjectRepository;
use LVT\OnlineExam\Database\Repositories\TopicRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class TopicService
{
    private TopicRepository $topics;

    private SubjectRepository $subjects;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?TopicRepository $topics = null,
        ?SubjectRepository $subjects = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->topics = $topics ?? new TopicRepository();
        $this->subjects = $subjects ?? new SubjectRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(
        int $page = 1,
        int $perPage = 50,
        string $search = '',
        ?int $subjectId = null,
        ?int $parentId = null
    ): array|WP_Error {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        if ($subjectId !== null && $subjectId > 0) {
            $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $subjectId);
            if ($owned !== true) {
                return $owned;
            }
        }

        $page = max(1, $page);
        $perPage = min(200, max(1, $perPage));
        $result = $this->topics->listForTeacher(
            $teacherId,
            $this->auth->isSuperAdmin(),
            $page,
            $perPage,
            $search,
            $subjectId,
            $parentId
        );

        $items = array();
        foreach ($result['items'] as $row) {
            $items[] = $this->toArray($row);
        }

        return array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return list<array<string, mixed>>|WP_Error
     */
    public function listForSubject(int $subjectId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $subjectId);
        if ($owned !== true) {
            return $owned;
        }

        $items = array();
        foreach ($this->topics->listBySubject($subjectId) as $row) {
            $items[] = $this->toArray($row);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function get(int $id): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::TOPICS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->topics->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Topic not found.', 'lvt-online-exam'), array('status' => 404));
        }

        return $this->toArray($row);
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

        $subjectId = (int) ($input['subject_id'] ?? 0);
        if ($subjectId <= 0) {
            return new WP_Error('loe_invalid', __('subject_id is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $subjectId);
        if ($owned !== true) {
            return $owned;
        }

        $subject = $this->subjects->find($subjectId);
        if ($subject === null) {
            return new WP_Error('loe_not_found', __('Subject not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            return new WP_Error('loe_invalid', __('Topic name is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $parentId = isset($input['parent_id']) && $input['parent_id'] !== '' && $input['parent_id'] !== null
            ? (int) $input['parent_id']
            : null;
        if ($parentId !== null && $parentId > 0) {
            $parentCheck = $this->assertParentValid($parentId, $subjectId);
            if ($parentCheck !== true) {
                return $parentCheck;
            }
        } else {
            $parentId = null;
        }

        $id = $this->topics->create(array(
            'teacher_id' => (int) $subject->teacher_id,
            'subject_id' => $subjectId,
            'name' => $name,
            'parent_id' => $parentId,
        ));

        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Could not create topic.', 'lvt-online-exam'), array('status' => 500));
        }

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function update(int $id, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::TOPICS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->topics->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Topic not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array();
        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '') {
                return new WP_Error('loe_invalid', __('Topic name is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['name'] = $name;
        }

        if (array_key_exists('parent_id', $input)) {
            $parentId = $input['parent_id'] === null || $input['parent_id'] === ''
                ? null
                : (int) $input['parent_id'];
            if ($parentId !== null && $parentId > 0) {
                if ($parentId === $id) {
                    return new WP_Error('loe_invalid', __('Topic cannot be its own parent.', 'lvt-online-exam'), array('status' => 400));
                }
                $parentCheck = $this->assertParentValid($parentId, (int) $row->subject_id);
                if ($parentCheck !== true) {
                    return $parentCheck;
                }
            } else {
                $parentId = null;
            }
            $data['parent_id'] = $parentId;
        }

        if ($data !== array()) {
            $this->topics->updateRow($id, $data);
        }

        return $this->get($id);
    }

    public function delete(int $id): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::TOPICS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->topics->deleteRow($id);

        return true;
    }

    private function assertParentValid(int $parentId, int $subjectId): true|WP_Error
    {
        $parentOwned = $this->ownership->assertOwned(TableNames::TOPICS, $parentId);
        if ($parentOwned !== true) {
            return $parentOwned;
        }
        $parent = $this->topics->find($parentId);
        if ($parent === null) {
            return new WP_Error('loe_not_found', __('Parent topic not found.', 'lvt-online-exam'), array('status' => 404));
        }
        if ((int) $parent->subject_id !== $subjectId) {
            return new WP_Error('loe_invalid', __('Parent topic must belong to the same subject.', 'lvt-online-exam'), array('status' => 400));
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row): array
    {
        return array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'subject_id' => (int) $row->subject_id,
            'name' => (string) $row->name,
            'parent_id' => $row->parent_id !== null ? (int) $row->parent_id : null,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );
    }
}
